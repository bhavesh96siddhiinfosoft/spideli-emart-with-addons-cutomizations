<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Notifier;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\Commodities as C;
use App\Helpers\SimpleXlsx;
use Illuminate\Http\Request;

/**
 * Commodities Management (client's answers 16 Dec; docs/COMMODITIES-PLAN.md): the dashboard of the Commodities section, the
 * operator's Items screen (check / refuse; the interests with their proposed prices and who sent them, seen only here (C6, C7);
 * in progress; a deal from one interest, paid through Spideli or outside; settle, cancel and refund, the fee received), the
 * settings per region (the default fee, C9; the validity days), the reports (C13: CSV, XLSX; PDF = the browser's Print / PDF).
 */
class CommoditiesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** [section id, the admin's allowed regions, the regions [id => name]]. */
    private function scope($db)
    {
        $sectionId = C::currentSection(C::sections($db));
        $regions = [];
        foreach ((new Regions($db))->visible(false) as $id => $r) {
            $regions[$id] = (string)($r['name'] ?? $id);
        }
        return [$sectionId, Regions::allowedIds(), $regions];
    }

    private static function users($db, array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids), function ($x) { return preg_match(C::ID, $x); })));
        $out = [];
        foreach ($ids ? $db->getMany(array_map(function ($id) { return 'users/' . $id; }, $ids)) : [] as $p => $d) {
            if ($d) {
                $out[basename($p)] = ($d['data'] ?? $d) + ['id' => basename($p)];
            }
        }
        return $out;
    }

    /* ------------------------------------------------------------------ the section's dashboard */

    public function dashboard($sectionId = null)
    {
        $db = app(Firestore::class);
        $c = ['waiting' => 0, 'open' => 0, 'in_progress' => 0, 'settled' => 0, 'interests' => 0, 'toPay' => 0, 'feesOwed' => 0, 'usersPending' => 0];
        $latest = $pending = [];
        $error = null;
        try {
            [$sec, $allowed] = $this->scope($db);
            foreach ($db->query(C::ITEMS, [], [], 5000) as $r) {
                if (!C::visible($r['data'], $sec, $allowed)) {
                    continue;
                }
                $st = C::state($r['data']);
                if (isset($c[$st])) {
                    $c[$st]++;
                }
                if ($st === 'waiting') {
                    $latest[$r['id']] = $r['data'];
                }
            }
            foreach ($db->query(C::INTERESTS, [['status', '==', 'new']], [], 5000) as $r) {
                $c['interests']++;
            }
            foreach ($db->query(C::DEALS, [], [], 5000) as $r) {
                if (!C::visible($r['data'], $sec, $allowed)) {
                    continue;
                }
                $st = C::dealState($r['data']);
                $c['toPay'] += $st === 'awaiting_payment' ? 1 : 0;
                $c['feesOwed'] += $st === 'settled' && ($r['data']['payment'] ?? '') === 'outside' && empty($r['data']['feeReceived']) ? 1 : 0;
            }
            foreach ($db->query('users', [['commoditiesDocumentVerify', '==', false]], [], 5000) as $r) {   // C1: waiting for the document check
                $pending[$r['id']] = $r['data'] + ['id' => $r['id']];
            }
            $c['usersPending'] = count($pending);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.com_read_error');
        }
        uasort($latest, function ($a, $b) { return self::ts($a['createdAt'] ?? null) <=> self::ts($b['createdAt'] ?? null); });
        return view('commodities.dashboard', ['c' => $c, 'waiting' => array_slice($latest, 0, 10, true), 'pending' => array_slice($pending, 0, 50, true), 'error' => $error]);
    }

    /* ------------------------------------------------------------------ Document Verification (C1; user, 16 Dec) */

    /**
     * The customers who sent their Commodities documents: waiting for the check (commoditiesDocumentVerify false) and approved
     * (true), with what each Commodities document is at (sent / approved / refused); "Verify" opens the document review page.
     */
    public function verification(Request $request)
    {
        $db = app(Firestore::class);
        $rows = [];
        $types = [];
        $error = null;
        $f = in_array($request->query('state'), ['pending', 'approved'], true) ? $request->query('state') : '';
        try {
            foreach ($db->query('documents', [['type', '==', 'commodities']], [], 100) as $r) {
                if (($r['data']['enable'] ?? false) === true) {
                    $types[$r['id']] = (string)($r['data']['title'] ?? $r['id']);
                }
            }
            foreach (['pending' => false, 'approved' => true] as $state => $flag) {
                if ($f !== '' && $f !== $state) {
                    continue;
                }
                foreach ($db->query('users', [['commoditiesDocumentVerify', '==', $flag]], [], 2000) as $r) {
                    $rows[$r['id']] = $r['data'] + ['id' => $r['id'], 'state' => $state];
                }
            }
            $files = $rows ? $db->getMany(array_map(function ($uid) { return 'documents_verify/' . $uid; }, array_keys($rows))) : [];
            foreach ($rows as $uid => &$u) {
                $docs = (array)(($files['documents_verify/' . $uid]['data'] ?? [])['documents'] ?? []);
                $u['docs'] = ['uploaded' => 0, 'approved' => 0, 'rejected' => 0];
                foreach ($docs as $d) {
                    if (is_array($d) && isset($types[$d['documentId'] ?? ''])) {
                        $st = in_array($d['status'] ?? '', ['approved', 'rejected'], true) ? $d['status'] : 'uploaded';
                        $u['docs'][$st]++;
                    }
                }
                if ($u['state'] === 'pending' && $u['docs']['rejected'] > 0) {
                    $u['state'] = 'refused';   // a document refused: waiting for the customer to send it again
                }
            }
            unset($u);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.com_read_error');
        }
        uasort($rows, function ($a, $b) {
            return [['pending' => 0, 'refused' => 1, 'approved' => 2][$a['state']], C::personName($a)] <=> [['pending' => 0, 'refused' => 1, 'approved' => 2][$b['state']], C::personName($b)];
        });
        return view('commodities.verification', ['rows' => $rows, 'types' => $types, 'f' => $f, 'error' => $error]);
    }

    /* ------------------------------------------------------------------ Items (the operator's screen) */

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $users = [];
        $error = null;
        $f = ['status' => in_array($request->query('status'), C::STATUSES, true) ? $request->query('status') : '',
            'section' => in_array($request->query('section'), C::SECTIONS, true) ? $request->query('section') : '',
            'kind' => in_array($request->query('kind'), C::KINDS, true) ? $request->query('kind') : ''];
        // the date range picker (user, 16 Dec): the day the post was sent, in the panel's time zone; both ends or none
        [$from, $to] = self::dayRange((string)$request->query('from', ''), (string)$request->query('to', ''));
        $f += ['from' => $from ? $from->format('Y-m-d') : '', 'to' => $to ? $to->format('Y-m-d') : ''];
        try {
            [$sec, $allowed, $regions] = $this->scope($db);
            foreach ($db->query(C::ITEMS, [], [], 5000) as $r) {
                $d = $r['data'];
                if (!C::visible($d, $sec, $allowed) || ($f['status'] !== '' && C::state($d) !== $f['status'])
                    || ($f['section'] !== '' && ($d['section'] ?? '') !== $f['section']) || ($f['kind'] !== '' && ($d['kind'] ?? '') !== $f['kind'])
                    || ($from && (!(($d['createdAt'] ?? null) instanceof \DateTimeInterface) || $d['createdAt'] < $from || $d['createdAt'] > $to))) {
                    continue;
                }
                $rows[$r['id']] = $d + ['id' => $r['id']];
            }
            uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
            $users = self::users($db, array_column($rows, 'ownerId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.com_read_error');
            $regions = [];
        }
        return view('commodities.items.index', compact('rows', 'users', 'regions', 'f', 'error'));
    }

    public function show($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(C::ID, (string)$id) ? $db->get(C::ITEMS . '/' . $id) : null;
        if (!$doc) {
            return redirect()->route('com.items')->with('com_error', trans('lang.com_not_found'));
        }
        $item = $doc['data'] + ['id' => $id];
        $interests = [];
        foreach ($db->query(C::INTERESTS, [['itemId', '==', (string)$id]], [], 500) as $r) {
            $interests[$r['id']] = $r['data'] + ['id' => $r['id']];
        }
        uasort($interests, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        $deals = [];
        foreach ($db->query(C::DEALS, [['itemId', '==', (string)$id]], [], 100) as $r) {
            $deals[$r['id']] = $r['data'] + ['id' => $r['id']];
        }
        uasort($deals, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        $users = self::users($db, array_merge([(string)($item['ownerId'] ?? '')], array_column($interests, 'userId'), array_column($deals, 'buyerId'), array_column($deals, 'sellerId')));
        $rule = C::feeRule($db, $item);
        $region = (new Regions($db))->name((string)($item['regionId'] ?? ''));
        return view('commodities.items.show', compact('item', 'interests', 'deals', 'users', 'rule', 'region'));
    }

    /** approve | refuse | progress | reopen | cancel | extend | fee */
    public function act(Request $request, $id, $action)
    {
        $db = app(Firestore::class);
        try {
            $st = C::changeItem($db, $id, $action, $request->all(), $this->by());
        } catch (\RuntimeException $e) {
            return back()->with('com_error', trans('lang.' . $e->getMessage()));
        }
        $this->tell($db, $id, $action === 'approve' ? 'com_item_published' : ($action === 'refuse' ? 'com_item_refused' : (in_array($action, ['cancel'], true) ? 'com_item_status' : null)), $st,
            ['reason' => (string)$request->input('reason', '')]);
        return back()->with('com_ok', trans('lang.com_saved'));
    }

    /**
     * Deletes one post (route id) or the ticked ones (ids[]) with their interests (user, 16 Dec). A post that has a deal (any
     * status: money and the reports depend on it) is kept: cancel it instead.
     */
    public function destroy(Request $request, $id = null)
    {
        $db = app(Firestore::class);
        $ids = $id !== null ? [(string)$id] : array_values(array_unique(array_filter((array)$request->input('ids', []), 'is_string')));
        [$sec, $allowed] = $this->scope($db);
        $writes = [];
        $done = $kept = 0;
        foreach ($ids as $x) {
            $doc = preg_match(C::ID, $x) ? $db->get(C::ITEMS . '/' . $x) : null;
            if (!$doc || !C::visible($doc['data'], $sec, $allowed)) {
                continue;
            }
            if ($db->query(C::DEALS, [['itemId', '==', $x]], [], 1)) {
                $kept++;
                continue;
            }
            $writes[] = $db->write('delete', C::ITEMS . '/' . $x, []);
            foreach ($db->query(C::INTERESTS, [['itemId', '==', $x]], [], 500) as $r) {
                $writes[] = $db->write('delete', C::INTERESTS . '/' . $r['id'], []);
            }
            $done++;
        }
        foreach (array_chunk($writes, 400) as $chunk) {
            $db->batch($chunk);
        }
        $r = redirect()->route('com.items');
        if (!$done && !$kept) {
            return $r->with('com_error', $id !== null ? trans('lang.com_not_found') : trans('lang.com_select_first'));
        }
        if ($kept) {
            $r = $r->with('com_error', trans('lang.com_err_has_deal', ['n' => $kept]));
        }
        return $done ? $r->with('com_ok', trans('lang.com_deleted_n', ['n' => $done])) : $r;
    }

    /** A deal from one interest (C10). */
    public function deal(Request $request, $id)
    {
        $db = app(Firestore::class);
        try {
            $dealId = C::makeDeal($db, $id, (string)$request->input('interestId'), $request->input('amount'), (string)$request->input('payment'), $this->by());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('com_error', trans('lang.' . $e->getMessage()));
        }
        $d = $db->get(C::DEALS . '/' . $dealId)['data'];
        if ($d['payment'] === 'spideli') {   // the buyer is asked to pay it (spideli.com or the app)
            (new Notifier($db))->send($d['buyerId'], 'com_deal_to_pay', ['code' => (string)$d['itemCode'], 'amount' => C::amount($d['amount'], $d['currency'])], ['dealId' => $dealId, 'itemId' => (string)$id]);
        }
        return back()->with('com_ok', trans('lang.com_deal_made'));
    }

    /** settle | cancel | fee-received */
    public function dealAct(Request $request, $dealId, $action)
    {
        $db = app(Firestore::class);
        try {
            if ($action === 'settle') {
                $net = C::settleDeal($db, $dealId, $this->by());
                $d = $db->get(C::DEALS . '/' . $dealId)['data'];
                if ($net > 0) {
                    (new Notifier($db))->send($d['sellerId'], 'com_deal_paid', ['code' => (string)$d['itemCode'], 'amount' => C::amount($net, $d['currency'])], ['dealId' => $dealId]);
                }
                $this->tell($db, (string)$d['itemId'], 'com_item_status', 'settled');
            } elseif ($action === 'cancel') {
                C::cancelDeal($db, $dealId, (string)$request->input('reason', ''), $this->by());
            } else {
                C::feeReceived($db, $dealId, $this->by());
            }
        } catch (\RuntimeException $e) {
            return back()->with('com_error', trans('lang.' . $e->getMessage()));
        }
        return back()->with('com_ok', trans('lang.com_saved'));
    }

    /** Tells the item's owner (App Notification templates; push + e-mail). */
    private function tell($db, $itemId, $type, $status, array $more = [])
    {
        if (!$type) {
            return;
        }
        $doc = $db->get(C::ITEMS . '/' . $itemId);
        if (!$doc || empty($doc['data']['ownerId'])) {
            return;
        }
        (new Notifier($db))->send($doc['data']['ownerId'], $type, ['code' => (string)($doc['data']['code'] ?? ''), 'title' => (string)($doc['data']['title'] ?? ''),
            'status' => trans('lang.com_status_' . $status)] + $more, ['itemId' => (string)$itemId]);
    }

    /* ------------------------------------------------------------------ settings per region (C9) */

    public function settings()
    {
        $db = app(Firestore::class);
        [, , $regions] = $this->scope($db);
        $values = [];
        foreach ($regions as $rid => $name) {
            $values[$rid] = C::settings($db, $rid);
        }
        $cur = [];
        foreach ($regions as $rid => $n) {
            $cur[$rid] = (new Regions($db))->currencyOf($rid);
        }
        return view('commodities.settings', compact('regions', 'values', 'cur'));
    }

    public function settingsSave(Request $request)
    {
        $db = app(Firestore::class);
        [, , $regions] = $this->scope($db);
        $e = [];
        $writes = [];
        foreach ($regions as $rid => $name) {
            $type = (string)$request->input("feeType.$rid", 'percent');
            $value = $request->input("feeValue.$rid", 0);
            $days = $request->input("validityDays.$rid", 30);
            if (!in_array($type, C::FEE_TYPES, true) || !is_numeric($value) || $value < 0 || ($type === 'percent' && $value > 100)) {
                $e[] = trans('lang.com_err_fee') . ' (' . $name . ')';
                continue;
            }
            if (!is_numeric($days) || $days < 1 || $days > 365) {
                $e[] = trans('lang.com_err_days') . ' (' . $name . ')';
                continue;
            }
            $writes[] = $db->write('set', C::SETTINGS . '/' . $rid, ['regionId' => $rid, 'feeType' => $type, 'feeValue' => (float)$value, 'validityDays' => (int)$days,
                'updatedAt' => Value::serverTimestamp()]);
        }
        if ($e) {
            return back()->withInput()->with('com_errors', $e);
        }
        if ($writes) {
            $db->batch($writes);
        }
        return redirect()->route('com.settings')->with('com_ok', trans('lang.com_saved'));
    }

    /* ------------------------------------------------------------------ reports (C13) */

    /** The report's tables for a period (Y-m-d) and a region: [title => [header, rows...]]. */
    public static function reportTables($db, $sec, array $allowed, $region, \DateTimeInterface $from, \DateTimeInterface $to, array $products)
    {
        $in = function ($at) use ($from, $to) { return $at instanceof \DateTimeInterface && $at >= $from && $at <= $to; };
        $byKind = ['available|product' => 0, 'available|service' => 0, 'needs|product' => 0, 'needs|service' => 0];
        $byProduct = $byRegion = $status = [];
        $items = [];
        foreach ($db->query(C::ITEMS, [], [], 10000) as $r) {
            $d = $r['data'];
            if (!C::visible($d, $sec, $allowed) || ($region !== '' && ($d['regionId'] ?? '') !== $region)) {
                continue;
            }
            $items[$r['id']] = $d;
            if (!$in($d['createdAt'] ?? null)) {
                continue;
            }
            $k = ($d['section'] ?? 'available') . '|' . ($d['kind'] ?? 'product');
            $byKind[$k] = ($byKind[$k] ?? 0) + 1;
            $p = ($d['kind'] ?? '') === 'service' ? trans('lang.com_kind_service') : ((string)($d['productName'] ?? '') ?: ($products[$d['productId'] ?? '']['name'] ?? '-'));
            $byProduct[$p] = ($byProduct[$p] ?? 0) + 1;
            $st = C::state($d);
            $status[$st] = ($status[$st] ?? 0) + 1;
        }
        $interests = 0;
        foreach ($db->query(C::INTERESTS, [], [], 20000) as $r) {
            if (isset($items[$r['data']['itemId'] ?? '']) && $in($r['data']['createdAt'] ?? null)) {
                $interests++;
            }
        }
        $settled = 0;
        $days = 0.0;
        $fees = [];
        foreach ($db->query(C::DEALS, [], [], 20000) as $r) {
            $d = $r['data'];
            if (!isset($items[$d['itemId'] ?? '']) || C::dealState($d) !== 'settled' || !$in($d['settledAt'] ?? null)) {
                continue;
            }
            $settled++;
            $it = $items[$d['itemId']];
            if (($it['createdAt'] ?? null) instanceof \DateTimeInterface) {
                $days += max(0, ($d['settledAt']->getTimestamp() - $it['createdAt']->getTimestamp()) / 86400);
            }
            $cur = (string)($d['currency'] ?? '');
            $fees[$cur] = $fees[$cur] ?? ['spideli' => 0, 'outside_owed' => 0, 'outside_received' => 0, 'amount' => 0, 'count' => 0];
            $fees[$cur]['count']++;
            $fees[$cur]['amount'] += (float)($d['amount'] ?? 0);
            $fee = (float)($d['fee']['amount'] ?? 0);
            if (($d['payment'] ?? '') === 'spideli') {
                $fees[$cur]['spideli'] += $fee;
            } elseif (!empty($d['feeReceived'])) {
                $fees[$cur]['outside_received'] += $fee;
            } else {
                $fees[$cur]['outside_owed'] += $fee;
            }
        }
        $t = [];
        $t[trans('lang.com_rep_posted')] = array_merge([[trans('lang.com_section'), trans('lang.com_kind'), trans('lang.com_rep_count')]], array_map(function ($k, $n) {
            [$s, $kd] = explode('|', $k);
            return [trans('lang.com_section_' . $s), trans('lang.com_kind_' . $kd), $n];
        }, array_keys($byKind), $byKind));
        arsort($byProduct);
        $t[trans('lang.com_rep_by_product')] = array_merge([[trans('lang.com_product'), trans('lang.com_rep_count')]], array_map(function ($p, $n) { return [$p, $n]; }, array_keys($byProduct), $byProduct));
        $t[trans('lang.com_rep_by_status')] = array_merge([[trans('lang.status'), trans('lang.com_rep_count')]], array_map(function ($s, $n) { return [trans('lang.com_status_' . $s), $n]; }, array_keys($status), $status));
        $t[trans('lang.com_rep_activity')] = [[trans('lang.com_rep_figure'), trans('lang.com_rep_value')],
            [trans('lang.com_rep_interests'), $interests], [trans('lang.com_rep_settled'), $settled],
            [trans('lang.com_rep_avg_days'), $settled ? round($days / $settled, 1) : 0]];
        $rows = [[trans('lang.com_currency'), trans('lang.com_rep_deals'), trans('lang.com_rep_amount'), trans('lang.com_rep_fee_spideli'), trans('lang.com_rep_fee_owed'), trans('lang.com_rep_fee_received')]];
        foreach ($fees as $cur => $v) {
            $rows[] = [$cur, $v['count'], C::round($v['amount'], $cur), C::round($v['spideli'], $cur), C::round($v['outside_owed'], $cur), C::round($v['outside_received'], $cur)];
        }
        $t[trans('lang.com_rep_fees')] = $rows;
        return $t;
    }

    private function reportInput(Request $request, array $regions)
    {
        $utc = new \DateTimeZone('UTC');
        $to = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$request->query('to', ''), $utc) ?: new \DateTimeImmutable('today', $utc);
        $from = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$request->query('from', ''), $utc) ?: $to->modify('first day of this month');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $region = isset($regions[(string)$request->query('region')]) ? (string)$request->query('region') : '';
        return [$from, $to->setTime(23, 59, 59), $region];
    }

    public function reports(Request $request)
    {
        $db = app(Firestore::class);
        $tables = [];
        $error = null;
        [$sec, $allowed, $regions] = $this->scope($db);
        [$from, $to, $region] = $this->reportInput($request, $regions);
        try {
            $tables = self::reportTables($db, $sec, $allowed, $region, $from, $to, $this->products($db));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.com_read_error');
        }
        return view('commodities.reports', ['tables' => $tables, 'regions' => $regions, 'region' => $region, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'),
            'xlsx' => SimpleXlsx::available(), 'error' => $error]);
    }

    /** csv | xlsx (PDF: the page's Print / PDF button, as the Real Estate reports) */
    public function reportsExport(Request $request, $format)
    {
        $db = app(Firestore::class);
        [$sec, $allowed, $regions] = $this->scope($db);
        [$from, $to, $region] = $this->reportInput($request, $regions);
        $tables = self::reportTables($db, $sec, $allowed, $region, $from, $to, $this->products($db));
        $name = 'commodities-report-' . $from->format('Y-m-d') . '-' . $to->format('Y-m-d');
        if ($format === 'xlsx') {
            $bytes = SimpleXlsx::build($tables);
            if ($bytes === null) {
                return back()->with('com_error', trans('lang.com_xlsx_unavailable'));
            }
            return response($bytes, 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $name . '.xlsx"']);
        }
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($tables as $title => $rows) {
            fputcsv($out, [$title]);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fputcsv($out, []);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="' . $name . '.csv"']);
    }

    /* ------------------------------------------------------------------ helpers */

    /** Y-m-d .. Y-m-d (either order) as [start of the first day, end of the last day] in the panel's time zone; [null, null] if not both valid. */
    public static function dayRange($from, $to)
    {
        $tz = new \DateTimeZone(config('app.timezone'));
        $a = \DateTimeImmutable::createFromFormat('!Y-m-d', $from, $tz);
        $b = \DateTimeImmutable::createFromFormat('!Y-m-d', $to, $tz);
        if (!$a || !$b || $a->format('Y-m-d') !== $from || $b->format('Y-m-d') !== $to) {
            return [null, null];
        }
        if ($a > $b) {
            [$a, $b] = [$b, $a];
        }
        return [$a, $b->setTime(23, 59, 59)];
    }

    private function products($db)
    {
        $out = [];
        foreach ($db->query(C::PRODUCTS, [], [], 2000) as $r) {
            $out[$r['id']] = $r['data'];
        }
        return $out;
    }

    private function by()
    {
        return 'admin:' . (string)(auth()->id() ?? '');
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
