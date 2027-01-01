<?php

namespace App\Support;

use App\Finance\Firestore;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * F83: the events that need an admin's attention, found every minute (php artisan webpush:notify, in the scheduler) and
 * sent as browser notifications to the admins whose role can open the page of that event (the same permission as the
 * page's route: group + route in the `permissions` table).
 *
 * Every kind found is also kept for the header bell (admin_notices, 30 days), pop-ups or not.
 *
 * Each source is read with ONE query "time field > last check" on a single field (no composite index), up to 100 new
 * documents a minute, then filtered here. The first run only remembers "now" (nothing old is announced). The last check
 * of each source is kept in the cache (webpush_since_{source}).
 *
 * Sources (see the research of 1 Jan 2027 in the F83 bug report entry):
 *  - support:   chat, createdAt (= time of the last message), type "adminchat", lastSenderId not "admin"
 *  - complaints: complaints, createdAt
 *  - payouts of stores / providers: payouts, paidDate (the request time), paymentStatus "Pending", role "provider" or none
 *  - payouts of drivers / owners: driver_payouts, paidDate, "Pending"; owner when users/{driverID}.isOwner
 *  - Real Estate / Travel / Rental withdrawals: re_withdrawals / tr_withdrawals / rental_withdrawals, createdAt, "pending"
 *  - accounts to approve: users, createdAt, role vendor / driver (isOwner: fleet owner), neither isDocumentVerify nor
 *    isAutoVerify true
 */
class WebPushEvents
{
    const LIMIT = 100;

    /** source => [collection, time field, [permission group, route], page route, text key] */
    const ADMIN = [
        'support' => ['chat', 'createdAt', ['supportHistory', 'supportHistory.list'], 'users.support', 'wp_ev_support'],
        'complaints' => ['complaints', 'createdAt', ['complaints', 'complaints'], 'complaints', 'wp_ev_complaints'],
        'payouts' => ['payouts', 'paidDate', null, null, null],                 // split: stores / providers
        'driver_payouts' => ['driver_payouts', 'paidDate', null, null, null],   // split: drivers / owners
        're_withdrawals' => ['re_withdrawals', 'createdAt', ['realestate-withdrawals', 're.withdrawals'], 're.withdrawals', 'wp_ev_re_withdrawals'],
        'tr_withdrawals' => ['tr_withdrawals', 'createdAt', ['travel-withdrawals', 'tr.withdrawals'], 'tr.withdrawals', 'wp_ev_tr_withdrawals'],
        'rental_withdrawals' => ['rental_withdrawals', 'createdAt', ['rental-withdrawals', 'rm.withdrawals'], 'rm.withdrawals', 'wp_ev_rm_withdrawals'],
        'accounts' => ['users', 'createdAt', null, null, null],                  // split: stores / drivers / owners
    ];

    /** The split sources: kind => [[permission group, route], page route, text key] */
    const KINDS = [
        'payout_store' => [['payout-request-vendor', 'payout-request.vendor'], 'payoutRequests.vendor', 'wp_ev_payout_store'],
        'payout_provider' => [['payout-request-provider', 'payout-request.provider'], 'payoutRequests.providers', 'wp_ev_payout_provider'],
        'payout_driver' => [['payout-request-driver', 'payout-request.driver'], 'payoutRequests.drivers', 'wp_ev_payout_driver'],
        'payout_owner' => [['payout-request-owner', 'payout-request.owner'], 'payoutRequests.owners', 'wp_ev_payout_owner'],
        'pending_store' => [['pending_vendors', 'pending.vendors.list'], 'vendors.pending', 'wp_ev_pending_store'],
        'pending_driver' => [['pending_drivers', 'pending.driver.list'], 'drivers.pending', 'wp_ev_pending_driver'],
        'pending_owner' => [['pending_owners', 'pending.owner.list'], 'owners.pending', 'wp_ev_pending_owner'],
    ];

    /** Runs every source once. Returns [kind => number of new events] (what was announced). */
    public static function runAdmin($now = null)
    {
        $now = $now ?: new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $pushOn = WebPush::settings(true)['enabled'];   // the header bell works even while browser pop-ups are off
        $db = app(Firestore::class);
        $found = [];   // kind => count
        foreach (self::ADMIN as $source => [$coll, $field]) {
            try {
                $docs = self::newSince($db, $source, $coll, $field, $now);
            } catch (\Throwable $e) {
                Log::warning('Web push: ' . $source . ' not read: ' . $e->getMessage());
                continue;
            }
            foreach (self::kindsOf($db, $source, $docs) as $kind) {
                $found[$kind] = ($found[$kind] ?? 0) + 1;
            }
        }
        foreach ($found as $kind => $count) {
            self::remember($kind, $count, $now);
            if ($pushOn) {
                self::announce($kind, $count);
            }
        }
        self::prune($now);
        return $found;
    }

    /** The documents of a source newer than its last check; moves the check forward. */
    protected static function newSince(Firestore $db, $source, $coll, $field, \DateTimeImmutable $now)
    {
        $key = 'webpush_since_' . $source;
        $since = Cache::get($key);
        if (!$since) {
            Cache::forever($key, $now->format(DATE_ATOM));   // first run: from now on only
            return [];
        }
        $since = new \DateTimeImmutable($since);
        $docs = $db->query($coll, [[$field, '>', $since]], [[$field, 'asc']], self::LIMIT);
        $max = $since;
        foreach ($docs as $d) {
            $t = $d['data'][$field] ?? null;
            if ($t instanceof \DateTimeInterface && $t > $max) {
                $max = \DateTimeImmutable::createFromInterface($t);
            }
        }
        Cache::forever($key, $max->format('Y-m-d\TH:i:s.uP'));
        return $docs;
    }

    /** The kind of each new document that is an event ([] for the others). */
    protected static function kindsOf(Firestore $db, $source, array $docs)
    {
        $out = [];
        $owners = [];
        if ($source === 'driver_payouts') {
            $ids = array_values(array_unique(array_filter(array_map(function ($d) { return (string)($d['data']['driverID'] ?? ''); }, $docs), 'strlen')));
            foreach ($ids ? $db->getMany(array_map(function ($id) { return 'users/' . $id; }, $ids)) : [] as $u) {
                if ($u && ($u['data']['isOwner'] ?? false) === true) {
                    $owners[(string)$u['id']] = true;
                }
            }
        }
        foreach ($docs as $doc) {
            $d = (array)($doc['data'] ?? []);
            switch ($source) {
                case 'support':
                    if (($d['type'] ?? '') === 'adminchat' && (string)($d['lastSenderId'] ?? '') !== 'admin') {
                        $out[] = 'support';
                    }
                    break;
                case 'complaints':
                    $out[] = 'complaints';
                    break;
                case 'payouts':
                    if (($d['paymentStatus'] ?? '') === 'Pending') {
                        $out[] = ($d['role'] ?? '') === 'provider' ? 'payout_provider' : 'payout_store';
                    }
                    break;
                case 'driver_payouts':
                    if (($d['paymentStatus'] ?? '') === 'Pending') {
                        $out[] = isset($owners[(string)($d['driverID'] ?? '')]) ? 'payout_owner' : 'payout_driver';
                    }
                    break;
                case 're_withdrawals':
                case 'tr_withdrawals':
                case 'rental_withdrawals':
                    if (($d['status'] ?? '') === 'pending') {
                        $out[] = $source;
                    }
                    break;
                case 'accounts':
                    if (($d['isDocumentVerify'] ?? false) === true || ($d['isAutoVerify'] ?? false) === true) {
                        break;
                    }
                    $role = (string)($d['role'] ?? '');
                    if ($role === 'vendor') {
                        $out[] = 'pending_store';
                    } elseif ($role === 'driver') {
                        $out[] = ($d['isOwner'] ?? false) === true ? 'pending_owner' : 'pending_driver';
                    }
                    break;
            }
        }
        return $out;
    }

    /** The header bell (admin_notices): one row per kind and run. */
    protected static function remember($kind, $count, \DateTimeImmutable $now)
    {
        try {
            DB::table('admin_notices')->insert(['kind' => $kind, 'count' => (int)$count, 'created_at' => $now->format('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
            Log::warning('Admin notice not kept: ' . $e->getMessage());
        }
    }

    /** The bell keeps 30 days. */
    protected static function prune(\DateTimeImmutable $now)
    {
        try {
            DB::table('admin_notices')->where('created_at', '<', $now->modify('-30 days')->format('Y-m-d H:i:s'))->delete();
        } catch (\Throwable $e) {
        }
    }

    /** The kinds an admin's role can open (the page's own permission), for the bell. */
    public static function kindsFor($user)
    {
        $have = [];
        foreach (DB::table('permissions')->where('role_id', $user->role_id)->get(['permission', 'routes']) as $p) {
            $have[$p->permission . '|' . $p->routes] = true;
        }
        $out = [];
        foreach (array_merge(array_keys(self::KINDS), ['support', 'complaints', 're_withdrawals', 'tr_withdrawals', 'rental_withdrawals']) as $kind) {
            $m = self::meta($kind);
            if ($m && isset($have[$m[0][0] . '|' . $m[0][1]])) {
                $out[] = $kind;
            }
        }
        return $out;
    }

    /** [permission group, route], page route, text key of a kind. */
    public static function meta($kind)
    {
        if (isset(self::KINDS[$kind])) {
            return self::KINDS[$kind];
        }
        $a = self::ADMIN[$kind] ?? null;
        return $a ? [$a[2], $a[3], $a[4]] : null;
    }

    /** The admins (users.id) whose role can open the page: the page's own permission (group + route). */
    public static function adminsWith(array $perm)
    {
        $roles = DB::table('permissions')->where('permission', $perm[0])->where('routes', $perm[1])->pluck('role_id')->unique()->all();
        return $roles ? User::whereIn('role_id', $roles)->pluck('id')->map(function ($id) { return (string)$id; })->all() : [];
    }

    protected static function announce($kind, $count)
    {
        $m = self::meta($kind);
        if (!$m) {
            return 0;
        }
        [$perm, $route, $text] = $m;
        if (!\Illuminate\Support\Facades\Route::has($route)) {
            Log::warning('Web push: no page ' . $route . ' for ' . $kind);
            return 0;
        }
        $tokens = WebPush::tokensOf('admin', self::adminsWith($perm));
        if (!$tokens) {
            return 0;
        }
        return WebPush::send($tokens, [
            'title' => trans('lang.' . $text . '_title'),
            'body' => trans_choice('lang.' . $text . '_body', $count, ['count' => $count]),
            'url' => route($route),
            'tag' => 'spideli-' . $kind,
        ]);
    }
}
