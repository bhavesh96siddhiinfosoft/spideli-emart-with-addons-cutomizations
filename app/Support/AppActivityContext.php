<?php

namespace App\Support;

use App\Finance\Firestore;
use Illuminate\Support\Facades\DB;

/**
 * F37 (4 Dec 2026): who each entry of System log > "Users (apps and panels)" is,
 * with their store or provider and the region, and what an on / off or status
 * value went from and to.
 *
 * A person signed in to Firebase: their name and role, and their store (store
 * owners, employees and drivers point to it with vendorID) or provider (a
 * worker's providerId). Nobody signed in: an admin-panel save of the same record
 * at the same time is that admin; otherwise the record's own store or person.
 * The region: the record's regionId, else its store's, else the person's.
 */
class AppActivityContext
{
    const KINDS = ['vendor' => 'Store owner', 'employee' => 'Store employee', 'provider' => 'Provider', 'worker' => 'Worker', 'driver' => 'Driver', 'customer' => 'Customer'];
    const LABELS = ['status' => 'Status', 'paymentStatus' => 'Payment', 'payment_status' => 'Payment', 'isEnabled' => 'Enabled', 'isEnable' => 'Enabled',
        'enabled' => 'Enabled', 'publish' => 'Published', 'isActive' => 'Active', 'active' => 'Active', 'online' => 'Online', 'isPublic' => 'Public',
        'reststatus' => 'Open', 'isOpen' => 'Open', 'isDocumentVerify' => 'Documents verified', 'verified' => 'Verified', 'approved' => 'Approved',
        'isApproved' => 'Approved', 'kycStatus' => 'Identity check'];
    /** An admin-panel save this close to a "not signed in" write of the same record is that admin's. */
    const ADMIN_SECONDS = 120;

    public $users = [];     // uid => data + _kind
    public $stores = [];    // vendors id => data
    public $regions = [];   // regions id => name
    public $admins = [];    // log entry id => admin name

    private $db;
    private $loaded = [];

    public function __construct(Firestore $db)
    {
        $this->db = $db;
    }

    private static function okId($id)
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{4,128}$/', $id);
    }

    private function many($collection, array $ids)
    {
        $out = [];
        foreach (array_chunk(array_values(array_unique($ids)), 100) as $chunk) {
            foreach ($this->db->getMany(array_map(function ($i) use ($collection) { return $collection . '/' . $i; }, $chunk)) as $doc) {
                if ($doc) {
                    $out[$doc['id']] = $doc['data'];
                }
            }
        }
        return $out;
    }

    /** Reads what these entries need (each person, store and region once). */
    public function load(array $rows)
    {
        try {
            if (!$this->regions) {   // for the filter too, even when there is no entry
                foreach ($this->db->query('regions', [], [], 300) as $g) {
                    $this->regions[$g['id']] = (string)($g['data']['name'] ?? $g['id']);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
        $rows = array_values(array_filter($rows, function ($r) { return !isset($this->loaded[$r['id']]); }));
        if (!$rows) {
            return $this;
        }
        foreach ($rows as $r) {
            $this->loaded[$r['id']] = true;
        }
        try {
            $ids = [];
            foreach ($rows as $r) {
                foreach (array_merge([$r['data']['uid'] ?? null], (array)($r['data']['owners'] ?? [])) as $i) {
                    if (self::okId($i) && !isset($this->users[$i]) && !isset($this->stores[$i])) {
                        $ids[$i] = true;
                    }
                }
            }
            $ids = array_keys($ids);
            $users = $ids ? $this->many('users', $ids) : [];
            foreach ($users as $id => $u) {
                $this->users[$id] = $u + ['_kind' => $u['role'] ?? 'customer'];
            }
            $left = array_values(array_diff($ids, array_keys($users)));
            $workers = $left ? $this->many('providers_workers', $left) : [];
            foreach ($workers as $id => $w) {
                $this->users[$id] = $w + ['_kind' => 'worker'];
            }
            // the stores: an owner id that is a store, and each person's own store
            $storeIds = array_values(array_diff($left, array_keys($workers)));
            foreach ($users as $u) {
                if (self::okId($u['vendorID'] ?? null)) {
                    $storeIds[] = $u['vendorID'];
                }
            }
            $storeIds = array_values(array_diff(array_unique($storeIds), array_keys($this->stores)));
            foreach ($storeIds ? $this->many('vendors', $storeIds) : [] as $id => $s) {
                $this->stores[$id] = $s;
            }
            // the people behind them: a store's owner, a worker's provider
            $more = [];
            foreach ($this->stores as $s) {
                if (self::okId($s['author'] ?? null) && !isset($this->users[$s['author']])) {
                    $more[] = $s['author'];
                }
            }
            foreach ($workers as $w) {
                if (self::okId($w['providerId'] ?? null) && !isset($this->users[$w['providerId']])) {
                    $more[] = $w['providerId'];
                }
            }
            foreach ($more ? $this->many('users', $more) : [] as $id => $u) {
                $this->users[$id] = $u + ['_kind' => $u['role'] ?? 'customer'];
            }
        } catch (\Throwable $e) {
            report($e);
        }
        $this->loadAdmins($rows);
        return $this;
    }

    /** "Not signed in" writes that an admin made from the admin panel (its own log has the same record, at the same moment). */
    private function loadAdmins(array $rows)
    {
        $tz = new \DateTimeZone(config('app.timezone'));
        $want = [];
        foreach ($rows as $r) {
            $d = $r['data'];
            if (empty($d['uid']) && ($d['at'] ?? null) instanceof \DateTimeInterface && isset($d['docId']) && $d['docId'] !== '') {
                $want[] = [$r['id'], (string)$d['docId'], \DateTimeImmutable::createFromInterface($d['at'])->setTimezone($tz)];
            }
        }
        if (!$want) {
            return;
        }
        try {
            $times = array_map(function ($w) { return $w[2]->getTimestamp(); }, $want);
            $found = DB::table('admin_activity_logs')->whereIn('doc_id', array_values(array_unique(array_column($want, 1))))
                ->whereIn('action', ['create', 'set', 'update', 'delete', 'request'])->whereNotNull('admin_id')
                ->where('created_at', '>=', date('Y-m-d H:i:s', min($times) - self::ADMIN_SECONDS - 3600))
                ->where('created_at', '<=', date('Y-m-d H:i:s', max($times) + self::ADMIN_SECONDS + 3600))
                ->get(['doc_id', 'admin_name', 'admin_email', 'created_at']);
        } catch (\Throwable $e) {
            report($e);
            return;
        }
        foreach ($want as [$id, $docId, $at]) {
            $best = null;
            foreach ($found as $a) {
                if ((string)$a->doc_id !== $docId) {
                    continue;
                }
                $gap = abs((new \DateTimeImmutable($a->created_at, $tz))->getTimestamp() - $at->getTimestamp());
                if ($gap <= self::ADMIN_SECONDS && ($best === null || $gap < $best[0])) {
                    $best = [$gap, $a->admin_name ?: $a->admin_email];
                }
            }
            if ($best) {
                $this->admins[$id] = (string)$best[1];
            }
        }
    }

    public function nameOf(array $u)
    {
        return trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? '')) ?: (string)($u['email'] ?? '');
    }

    public function kindOf(array $u)
    {
        return __(self::KINDS[$u['_kind'] ?? ''] ?? ucfirst((string)($u['_kind'] ?? '')));
    }

    /** The store or provider a person works for, as one line. */
    public function orgOf(array $u)
    {
        if (($u['_kind'] ?? '') === 'worker') {
            $p = $this->users[$u['providerId'] ?? ''] ?? null;
            return $p ? __('Provider') . ': ' . $this->nameOf($p) : null;
        }
        $s = $this->stores[$u['vendorID'] ?? ''] ?? null;
        return $s ? __('Store') . ': ' . ($s['title'] ?? '') : null;
    }

    /** Whose record it is: "Store: X (owner Y)", or a person. */
    public function ownerOf(array $d)
    {
        foreach ((array)($d['owners'] ?? []) as $o) {
            if (is_string($o) && isset($this->stores[$o])) {
                $s = $this->stores[$o];
                $own = $this->users[$s['author'] ?? ''] ?? null;
                return __('Store') . ': ' . ($s['title'] ?? $o) . ($own ? ' (' . __('owner') . ' ' . $this->nameOf($own) . ')' : '');
            }
        }
        foreach ((array)($d['owners'] ?? []) as $o) {
            if (is_string($o) && isset($this->users[$o])) {
                $u = $this->users[$o];
                $org = $this->orgOf($u);
                return $this->nameOf($u) . ' (' . $this->kindOf($u) . ')' . ($org ? ' · ' . $org : '');
            }
        }
        return null;
    }

    /** [main line, second line, kind] for the Who column. kind: person, deleted, admin or none. */
    public function who(array $r, array $labels)
    {
        $d = $r['data'];
        $uid = $d['uid'] ?? null;
        if ($uid) {
            $u = $this->users[$uid] ?? null;
            return $u ? [$this->nameOf($u) . ' (' . $this->kindOf($u) . ')', $this->orgOf($u), 'person'] : [__('Deleted account'), null, 'deleted'];
        }
        if (isset($this->admins[$r['id']])) {
            return [__('Admin') . ': ' . $this->admins[$r['id']], __('Admin panel'), 'admin'];
        }
        $owner = $this->ownerOf($d);
        return [__($labels[$d['authType'] ?? 'unknown'] ?? 'Unknown'), $owner ? __('Record of') . ' ' . $owner : null, 'none'];
    }

    public function regionOf(array $d)
    {
        $id = $d['regionId'] ?? null;
        if (!$id) {
            foreach ((array)($d['owners'] ?? []) as $o) {
                if (is_string($o) && !empty($this->stores[$o]['regionId'])) {
                    $id = $this->stores[$o]['regionId'];
                    break;
                }
            }
        }
        if (!$id) {
            foreach (array_merge([$d['uid'] ?? null], (array)($d['owners'] ?? [])) as $o) {
                $u = is_string($o) ? ($this->users[$o] ?? null) : null;
                if (!$u) {
                    continue;
                }
                $id = $u['regionId'] ?? (((array)($u['regionIds'] ?? []))[0] ?? null);
                if (!$id && !empty($this->stores[$u['vendorID'] ?? '']['regionId'])) {
                    $id = $this->stores[$u['vendorID']]['regionId'];
                }
                if ($id) {
                    break;
                }
            }
        }
        return is_string($id) && $id !== '' ? $id : null;
    }

    public function regionName(array $d)
    {
        $id = $this->regionOf($d);
        return $id === null ? null : ($this->regions[$id] ?? $id);
    }

    /** [[label, from, to], ...]: the on / off and status values (entries before 4 Dec: the status only). */
    public static function changes(array $d)
    {
        $show = function ($v) {
            return $v === null ? '—' : (is_bool($v) ? ($v ? __('Yes') : __('No')) : (string)$v);
        };
        $out = [];
        foreach ((array)($d['changes'] ?? []) as $k => $c) {
            if (is_array($c) && count($c) === 2) {
                $c = array_values($c);
                $out[] = [__(self::LABELS[$k] ?? $k), $show($c[0]), $show($c[1])];
            }
        }
        if (!$out && array_key_exists('statusTo', $d)) {
            $out[] = [__(self::LABELS[$d['statusField'] ?? 'status'] ?? 'Status'), $show($d['statusFrom'] ?? null), $show($d['statusTo'])];
        }
        return $out;
    }
}
