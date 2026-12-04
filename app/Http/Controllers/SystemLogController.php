<?php

namespace App\Http\Controllers;

use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * F37 (client): "Have a system log of the actions of all users of the admin
 * web panel." The page (permission system-log), its CSV export, and the
 * endpoint the panel's pages send their Firestore writes to.
 */
class SystemLogController extends Controller
{
    const OPS = ['create', 'set', 'update', 'delete'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    /** The filtered entries (newest first). */
    private function query(Request $request, array &$f)
    {
        $f = [
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$request->input('from')) ? $request->input('from') : now()->subDays(7)->format('Y-m-d'),
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$request->input('to')) ? $request->input('to') : now()->format('Y-m-d'),
            'admin' => (string)$request->input('admin', ''),
            'action' => in_array($request->input('action'), ActivityLog::ACTIONS, true) ? $request->input('action') : '',
            'collection' => mb_substr(trim((string)$request->input('collection', '')), 0, 100),
            'q' => mb_substr(trim((string)$request->input('q', '')), 0, 100),
        ];
        $q = DB::table('admin_activity_logs')
            ->where('created_at', '>=', $f['from'] . ' 00:00:00')
            ->where('created_at', '<', date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00');
        if ($f['admin'] !== '') {
            $q->where('admin_id', (int)$f['admin']);
        }
        if ($f['action'] !== '') {
            $q->where('action', $f['action']);
        }
        if ($f['collection'] !== '') {
            $q->where('collection', $f['collection']);
        }
        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('doc_id', 'like', $like)->orWhere('doc_path', 'like', $like)->orWhere('fields', 'like', $like)
                    ->orWhere('page', 'like', $like)->orWhere('admin_email', 'like', $like)->orWhere('ip', 'like', $like);
            });
        }
        return $q->orderBy('created_at', 'desc')->orderBy('id', 'desc');
    }

    /** F37: what app users did (user_activity_logs, written by the activity Cloud Functions). */
    const APP_RECORDS = ['vendor_orders' => 'Orders (stores)', 'rides' => 'Rides', 'parcel_orders' => 'Parcels', 'rental_orders' => 'Rentals',
        'provider_orders' => 'Service bookings', 'booked_table' => 'Table bookings', 'event_orders' => 'Event tickets', 'wallet' => 'Wallet',
        'payouts' => 'Store payouts', 'driver_payouts' => 'Driver payouts', 'vendors' => 'Stores', 'ledger_transactions' => 'Finance money',
        'loan_applications' => 'Loans', 'tontines' => 'Tontines', 'kyc_applications' => 'Identity checks',
        // F37 (4 Dec): what the store, provider and website panels save
        'vendor_products' => 'Products', 'coupons' => 'Store coupons', 'providers_coupons' => 'Provider coupons',
        'providers_services' => 'Provider services', 'providers_workers' => 'Workers', 'withdraw_method' => 'Withdraw methods',
        'subscription_history' => 'Subscriptions', 'documents_verify' => 'Documents', 'vendor_employee_roles' => 'Employee roles'];
    const WHO = ['app_user' => 'A signed-in user', 'unauthenticated' => 'Not signed in (admin panel pages, or other)', 'service_account' => 'Spideli\'s servers',
        'api_key' => 'An API key', 'system' => 'Firebase', 'unknown' => 'Unknown'];

    /** [rows on this page, total, names, error] for the App users tab. */
    private function appRows(Request $request, array &$f, $all = false)
    {
        $f = [
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$request->input('from')) ? $request->input('from') : now()->subDays(7)->format('Y-m-d'),
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$request->input('to')) ? $request->input('to') : now()->format('Y-m-d'),
            'person' => mb_substr(trim((string)$request->input('person', '')), 0, 128),
            'record' => array_key_exists((string)$request->input('record'), self::APP_RECORDS) ? (string)$request->input('record') : '',
            'op' => in_array($request->input('op'), self::OPS, true) ? $request->input('op') : '',
            'who' => array_key_exists((string)$request->input('who'), self::WHO) ? (string)$request->input('who') : '',
            'q' => mb_substr(trim((string)$request->input('q', '')), 0, 100),
        ];
        $db = app(\App\Finance\Firestore::class);
        $error = null;
        $rows = [];
        $limit = 3000;
        try {
            $tz = new \DateTimeZone(config('app.timezone'));
            $rows = $db->query('user_activity_logs', [
                ['at', '>=', new \DateTimeImmutable($f['from'] . ' 00:00:00', $tz)],
                ['at', '<', (new \DateTimeImmutable($f['to'] . ' 00:00:00', $tz))->modify('+1 day')],
            ], [['at', 'desc']], $limit);
        } catch (\Throwable $e) {
            report($e);
            $error = __('The app users\' log could not be read now. Try again.');
        }
        // A person: their id, or the e-mail / phone of their account.
        $person = $f['person'];
        if ($person !== '' && (strpos($person, '@') !== false || preg_match('/^\+?[0-9 ]{6,20}$/', $person))) {
            try {
                $phone = str_replace(' ', '', $person);
                $found = strpos($person, '@') !== false ? $db->query('users', [['email', '==', $person]], [], 1)
                    : ($db->query('users', [['phoneNumber', '==', $phone]], [], 1) ?: $db->query('users', [['phoneNumber', '==', '+' . ltrim($phone, '+')]], [], 1));
                $person = $found ? $found[0]['id'] : '-';
            } catch (\Throwable $e) {
                $person = '-';
            }
        }
        $q = mb_strtolower($f['q']);
        $rows = array_values(array_filter($rows, function ($r) use ($f, $person, $q) {
            $d = $r['data'];
            if ($f['record'] !== '' && ($d['collection'] ?? '') !== $f['record']) { return false; }
            if ($f['op'] !== '' && ($d['op'] ?? '') !== $f['op']) { return false; }
            if ($f['who'] !== '' && ($d['authType'] ?? '') !== $f['who']) { return false; }
            if ($person !== '' && ($d['uid'] ?? '') !== $person && !in_array($person, (array)($d['owners'] ?? []), true)) { return false; }
            if ($q !== '' && strpos(mb_strtolower(($d['docId'] ?? '') . ' ' . implode(' ', (array)($d['fields'] ?? [])) . ' ' . ($d['statusFrom'] ?? '') . ' ' . ($d['statusTo'] ?? '')), $q) === false) { return false; }
            return true;
        }));
        $total = count($rows);
        $page = max(1, (int)$request->input('page', 1));
        $shown = $all ? $rows : array_slice($rows, ($page - 1) * 50, 50);
        // who they are
        $uids = array_values(array_unique(array_filter(array_map(function ($r) { return $r['data']['uid'] ?? null; }, $shown), function ($u) { return is_string($u) && preg_match('/^[A-Za-z0-9_-]{4,128}$/', $u); })));
        $people = [];
        try {
            foreach ($uids ? $db->getMany(array_map(function ($u) { return 'users/' . $u; }, $uids)) : [] as $doc) {
                if ($doc) { $people[$doc['id']] = $doc['data'] + ['_kind' => $doc['data']['role'] ?? 'customer']; }
            }
            $left = array_values(array_diff($uids, array_keys($people)));
            foreach ($left ? $db->getMany(array_map(function ($u) { return 'providers_workers/' . $u; }, $left)) : [] as $doc) {
                if ($doc) { $people[$doc['id']] = $doc['data'] + ['_kind' => 'worker']; }
            }
        } catch (\Throwable $e) {
            report($e);
        }
        return [$shown, $total, $people, $error, $page, count($rows) >= $limit || $total >= $limit];
    }

    public function index(Request $request)
    {
        if ($request->input('tab') === 'app') {
            $f = [];
            [$rows, $total, $people, $error, $page, $capped] = $this->appRows($request, $f);
            return view('system_log.app', ['tab' => 'app', 'rows' => $rows, 'total' => $total, 'people' => $people, 'error' => $error, 'page' => $page, 'capped' => $capped,
                'f' => $f, 'records' => self::APP_RECORDS, 'who' => self::WHO]);
        }
        ActivityLog::prune();
        $f = [];
        $rows = $this->query($request, $f)->paginate(50)->withQueryString();
        return view('system_log.index', [
            'tab' => 'admin', 'rows' => $rows, 'f' => $f,
            'admins' => DB::table('users')->orderBy('name')->get(['id', 'name', 'email']),
            'collections' => DB::table('admin_activity_logs')->whereNotNull('collection')->where('created_at', '>=', now()->subDays(90))
                ->distinct()->orderBy('collection')->limit(300)->pluck('collection'),
        ]);
    }

    public function export(Request $request)
    {
        if ($request->input('tab') === 'app') {
            $f = [];
            [$rows, , $people] = $this->appRows($request, $f, true);
            $people = $this->appPeople($rows) + $people;
            return response()->streamDownload(function () use ($rows, $people) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Date', 'Who', 'Role', 'User id', 'Signed in as', 'Action', 'Record type', 'Record', 'Fields changed', 'Status from', 'Status to', 'Amount', 'Currency']);
                $tz = new \DateTimeZone(config('app.timezone'));
                foreach ($rows as $r) {
                    $d = $r['data']; $p = $people[$d['uid'] ?? ''] ?? null;
                    $cells = [($d['at'] ?? null) instanceof \DateTimeInterface ? $d['at']->setTimezone($tz)->format('Y-m-d H:i:s') : '', $p ? trim(($p['firstName'] ?? '') . ' ' . ($p['lastName'] ?? '')) : '',
                        $p['_kind'] ?? '', $d['uid'] ?? '', $d['authType'] ?? '', $d['op'] ?? '', $d['collection'] ?? '', $d['docId'] ?? '', implode(' ', (array)($d['fields'] ?? [])),
                        $d['statusFrom'] ?? '', $d['statusTo'] ?? '', $d['amount'] ?? '', $d['currency'] ?? ''];
                    fputcsv($out, array_map(function ($c) { $c = (string)$c; return $c !== '' && strpbrk($c[0], '=+-@') !== false ? "'" . $c : $c; }, $cells));
                }
                fclose($out);
            }, 'app-users-log-' . $f['from'] . '-to-' . $f['to'] . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        $f = [];
        $query = $this->query($request, $f);
        $name = 'system-log-' . $f['from'] . '-to-' . $f['to'] . '.csv';
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Admin', 'E-mail', 'Action', 'Record type', 'Record', 'Path', 'Method', 'Status', 'Fields', 'Page', 'Source', 'IP']);
            $query->limit(50000)->chunk(1000, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    $cells = [$r->created_at, $r->admin_name, $r->admin_email, $r->action, $r->collection, $r->doc_id, $r->doc_path, $r->method, $r->status, $r->fields, $r->page, $r->source, $r->ip];
                    // a cell starting with = + - @ is not read as a formula by a spreadsheet
                    fputcsv($out, array_map(function ($c) { $c = (string)$c; return $c !== '' && strpbrk($c[0], '=+-@') !== false ? "'" . $c : $c; }, $cells));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** The names of every person in the rows (for the export, which has more rows than one page). */
    private function appPeople(array $rows)
    {
        $uids = array_values(array_unique(array_filter(array_map(function ($r) { return $r['data']['uid'] ?? null; }, $rows), function ($u) { return is_string($u) && preg_match('/^[A-Za-z0-9_-]{4,128}$/', $u); })));
        $out = [];
        try {
            foreach (array_chunk($uids, 100) as $chunk) {
                foreach (app(\App\Finance\Firestore::class)->getMany(array_map(function ($u) { return 'users/' . $u; }, $chunk)) as $doc) {
                    if ($doc) { $out[$doc['id']] = $doc['data'] + ['_kind' => $doc['data']['role'] ?? 'customer']; }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
        return $out;
    }

    /** The writes the panel's pages made to Firestore (public/js/spideli-activity.js). */
    public function record(Request $request)
    {
        $entries = $request->input('entries');
        if (!is_array($entries)) {
            return response()->json(['ok' => false], 422);
        }
        $saved = 0;
        foreach (array_slice($entries, 0, 100) as $e) {
            if (!is_array($e)) {
                continue;
            }
            $op = (string)($e['op'] ?? '');
            $path = (string)($e['path'] ?? '');
            if (!in_array($op, self::OPS, true) || strlen($path) > 500 || !preg_match('#^[A-Za-z0-9_\-]+(/[^/\s]+)+$#', $path)) {
                continue;
            }
            $parts = explode('/', $path);
            $saved += ActivityLog::record($op, [
                'collection' => count($parts) > 2 ? $parts[0] . '/…/' . $parts[count($parts) - 2] : $parts[0],
                'doc_id' => end($parts),
                'doc_path' => $path,
                'fields' => is_array($e['fields'] ?? null) ? $e['fields'] : null,
                'page' => ActivityLog::pagePath($e['page'] ?? ''),
                'source' => 'browser',
            ]) ? 1 : 0;
        }
        return response()->json(['ok' => true, 'saved' => $saved]);
    }
}
