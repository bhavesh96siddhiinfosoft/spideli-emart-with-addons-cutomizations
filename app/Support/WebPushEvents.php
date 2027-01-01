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

    /* ============================================================ Store and Provider panels (F83, part 2) */

    /** The store employee role permission that makes an employee a "designated" receiver (store panel > Roles). */
    const STAFF_PERMISSION = 'Browser Notifications';
    const CANCEL_WINDOW_HOURS = 24;   // a cancellation has no time of its own: the orders of the last 24 h are looked at
    const CANCEL_LIMIT = 300;

    /** kind => [text key, page of the panel] */
    const PANEL_KINDS = [
        'store_order' => ['wp_ps_store_order', '/orders'],
        'store_cancel' => ['wp_ps_store_cancel', '/orders'],
        'store_payout' => ['wp_ps_payout', '/payments'],
        'store_chat' => ['wp_ps_chat', '/dashboard'],
        'provider_order' => ['wp_ps_provider_order', '/bookings'],
        'provider_cancel' => ['wp_ps_provider_cancel', '/bookings'],
        'provider_payout' => ['wp_ps_payout', '/payouts'],
        'provider_chat' => ['wp_ps_chat', '/dashboard'],
    ];

    /**
     * The new events of the stores and providers, sent to their designated users: a store's owner (vendors/{id}.author)
     * and its employees whose role has "Browser Notifications"; a provider's own account. Returns [kind => count].
     *  - new orders: vendor_orders createdAt > last check, "Order Placed", not POS; new bookings: provider_orders
     *  - cancelled by the customer: no time is written, so the orders of the last 24 h are read (300 at most) and each
     *    cancelled one is told once (ids remembered 2 days); a store's own cancellation (cancelledBy vendor) is not told
     *  - payout answered: payouts decidedAt > last check (written by the admin's payout pages since F83)
     *  - customer chat: chat_store / chat_provider createdAt > last check, last message from the customer; the collections
     *    come from the apps (not confirmed by the app developer yet), so nothing happens while they stay empty
     */
    public static function runPanels($now = null)
    {
        $now = $now ?: new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if (!WebPush::settings()['enabled']) {
            return [];
        }
        $db = app(Firestore::class);
        $events = [];   // [kind, 'store'|'provider', recipient id (store id or uid)]
        $read = function ($source, $coll, $field) use ($db, $now) {
            try {
                return self::newSince($db, $source, $coll, $field, $now);
            } catch (\Throwable $e) {
                Log::warning('Web push: ' . $source . ' not read: ' . $e->getMessage());
                return [];
            }
        };
        foreach ($read('panel_store_orders', 'vendor_orders', 'createdAt') as $d) {
            $o = (array)$d['data'];
            if (($o['status'] ?? '') === 'Order Placed' && ($o['isPosOrder'] ?? false) !== true) {
                $events[] = ['store_order', 'store', (string)($o['vendorID'] ?? ($o['vendor']['id'] ?? ''))];
            }
        }
        foreach ($read('panel_provider_orders', 'provider_orders', 'createdAt') as $d) {
            $o = (array)$d['data'];
            if (($o['status'] ?? '') === 'Order Placed') {
                $events[] = ['provider_order', 'provider', (string)($o['provider']['author'] ?? '')];
            }
        }
        foreach (['vendor_orders' => 'store', 'provider_orders' => 'provider'] as $coll => $panel) {
            foreach (self::newCancellations($db, $coll, $now) as $o) {
                $events[] = $panel === 'store'
                    ? ['store_cancel', 'store', (string)($o['vendorID'] ?? ($o['vendor']['id'] ?? ''))]
                    : ['provider_cancel', 'provider', (string)($o['provider']['author'] ?? '')];
            }
        }
        foreach ($read('panel_payouts', 'payouts', 'decidedAt') as $d) {
            $o = (array)$d['data'];
            if (!in_array($o['paymentStatus'] ?? '', ['Success', 'Reject', 'In Process'], true)) {
                continue;
            }
            $events[] = ($o['role'] ?? '') === 'provider' ? ['provider_payout', 'provider', (string)($o['vendorID'] ?? '')]
                : ['store_payout', 'store', (string)($o['vendorID'] ?? '')];
        }
        foreach (['chat_store' => 'store', 'chat_provider' => 'provider'] as $coll => $panel) {
            foreach ($read('panel_' . $coll, $coll, 'createdAt') as $d) {
                $c = (array)$d['data'];
                $from = (string)($c['lastSenderId'] ?? ''); $cust = (string)($c['customerId'] ?? ''); $to = (string)($c['restaurantId'] ?? '');
                if ($to !== '' && $from !== '' && $from === $cust) {
                    $events[] = [$panel . '_chat', $panel, $to];
                }
            }
        }
        // one notice per recipient and kind
        $groups = [];
        foreach ($events as [$kind, $panel, $to]) {
            if ($to === '') {
                continue;
            }
            $groups[$panel . '|' . $to . '|' . $kind] = ($groups[$panel . '|' . $to . '|' . $kind] ?? 0) + 1;
        }
        $found = [];
        $urls = self::panelUrls($db);
        foreach ($groups as $key => $count) {
            [$panel, $to, $kind] = explode('|', $key, 3);
            [$uids, $name] = $panel === 'store' ? self::storeReceivers($db, $to) : [[$to], ''];
            $tokens = $uids ? WebPush::tokensOf($panel, $uids) : [];
            $found[$kind] = ($found[$kind] ?? 0) + $count;
            if (!$tokens) {
                continue;
            }
            [$text, $page] = self::PANEL_KINDS[$kind];
            WebPush::send($tokens, [
                'title' => trans('lang.' . $text . '_title'),
                'body' => trans_choice('lang.' . $text . '_body', $count, ['count' => $count, 'store' => $name]),
                'url' => rtrim($urls[$panel], '/') . $page,
                'tag' => 'spideli-' . $kind . '-' . substr(md5($to), 0, 8),
            ]);
        }
        return $found;
    }

    /** The cancelled orders not told yet (the ids are remembered 2 days; the first run only remembers). */
    protected static function newCancellations(Firestore $db, $coll, \DateTimeImmutable $now)
    {
        $key = 'webpush_cancel_seen_' . $coll;
        $seen = Cache::get($key);
        $first = !is_array($seen);
        $seen = $first ? [] : $seen;
        try {
            $docs = $db->query($coll, [['createdAt', '>', $now->modify('-' . self::CANCEL_WINDOW_HOURS . ' hours')]], [['createdAt', 'desc']], self::CANCEL_LIMIT);
        } catch (\Throwable $e) {
            Log::warning('Web push: ' . $coll . ' cancellations not read: ' . $e->getMessage());
            return [];
        }
        $out = [];
        foreach ($docs as $d) {
            $o = (array)$d['data'];
            if (($o['status'] ?? '') !== 'Order Cancelled' || isset($seen[$d['id']])) {
                continue;
            }
            $seen[$d['id']] = $now->getTimestamp();
            if (!$first && ($o['cancelledBy'] ?? '') !== 'vendor') {
                $out[] = $o;
            }
        }
        $limit = $now->getTimestamp() - 2 * 86400;
        Cache::forever($key, array_filter($seen, function ($t) use ($limit) { return $t >= $limit; }));
        return $out;
    }

    /** A store's designated users: its owner, and its employees whose enabled role has "Browser Notifications". */
    public static function storeReceivers(Firestore $db, $storeId)
    {
        $store = $db->get('vendors/' . $storeId);
        if (!$store) {
            return [[$storeId], ''];   // a chat may name the owner's account itself
        }
        $s = (array)$store['data'];
        $uids = array_filter([(string)($s['author'] ?? '')], 'strlen');
        try {
            $staff = $db->query('users', [['vendorID', '==', (string)$storeId], ['role', '==', 'employee']], [], 50);
            $roleIds = array_values(array_unique(array_filter(array_map(function ($u) { return (string)($u['data']['employeePermissionId'] ?? ''); }, $staff), 'strlen')));
            $roles = $roleIds ? $db->getMany(array_map(function ($id) { return 'vendor_employee_roles/' . $id; }, $roleIds)) : [];
            $allowed = [];
            foreach ($roles as $r) {
                if ($r && self::roleAllows((array)$r['data'])) {
                    $allowed[(string)$r['id']] = true;
                }
            }
            foreach ($staff as $u) {
                if (isset($allowed[(string)($u['data']['employeePermissionId'] ?? '')])) {
                    $uids[] = (string)$u['id'];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Web push: staff of store ' . $storeId . ' not read: ' . $e->getMessage());
        }
        return [array_values(array_unique($uids)), (string)($s['title'] ?? '')];
    }

    public static function roleAllows(array $role)
    {
        if (($role['isEnable'] ?? true) === false) {
            return false;
        }
        foreach ((array)($role['permissions'] ?? []) as $p) {
            if (is_array($p) && ($p['title'] ?? '') === self::STAFF_PERMISSION && ($p['isActive'] ?? false) === true) {
                return true;
            }
        }
        return false;
    }

    /** The addresses of the Store and Provider panels (Global settings > store / provider URL). */
    protected static function panelUrls(Firestore $db)
    {
        try {
            $v = (array)($db->get('settings/Version')['data'] ?? []);
        } catch (\Throwable $e) {
            $v = [];
        }
        $ok = function ($u, $fallback) { return preg_match('#^https://#', (string)$u) ? (string)$u : $fallback; };
        return ['store' => $ok($v['storeUrl'] ?? '', 'https://spideli.com/store_panel'), 'provider' => $ok($v['providerUrl'] ?? '', 'https://spideli.com/provider_panel')];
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
