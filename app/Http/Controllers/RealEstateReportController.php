<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\RealEstate;
use App\Helpers\RealEstateReports as Rep;
use Illuminate\Http\Request;

/**
 * Real Estate > Reports (RE9, client's answers 10 Dec, D16 / D17; user D30-D32; spec R10), built from the records each time:
 *  - the region's figures for a period of months (listings, requests, rentals, rents paid with Spideli's commission, the
 *    agencies' fees, the owners' shares and repairs, what is owed and late, paid estimates); Print / PDF and CSV per table;
 *  - the monthly summary of an agency, an owner or a tenant (D17 +): view, Print / PDF, CSV.
 */
class RealEstateReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** [section id, the admin's allowed regions, the RE section's regions [id => name]]. */
    private function scope($db)
    {
        $sectionId = RealEstate::currentSection(RealEstate::sections($db));
        $allowed = Regions::allowedIds();
        $regions = [];
        foreach ((new Regions($db))->visible(false) as $id => $r) {
            $regions[$id] = (string)($r['name'] ?? $id);
        }
        return [$sectionId, $allowed, $regions];
    }

    private function figures(Request $request)
    {
        $db = app(Firestore::class);
        [$sectionId, $allowed, $regions] = $this->scope($db);
        $region = isset($regions[(string)$request->query('region')]) ? (string)$request->query('region') : '';
        $months = Rep::months(36);
        $to = in_array($request->query('to'), $months, true) ? $request->query('to') : $months[0];
        $from = in_array($request->query('from'), $months, true) ? $request->query('from') : $to;
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $visible = function (array $d) use ($sectionId, $allowed, $region) {
            return RealEstate::visible($d, $sectionId, $allowed) && ($region === '' || (string)($d['regionId'] ?? '') === $region);
        };
        return [Rep::region($db, $visible, $from, $to), compact('regions', 'region', 'months', 'from', 'to')];
    }

    public function index(Request $request)
    {
        $tables = [];
        $error = null;
        $f = ['regions' => [], 'region' => '', 'months' => Rep::months(36), 'from' => '', 'to' => ''];
        try {
            [$tables, $f] = $this->figures($request);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return view('realestate.reports.index', $f + ['tables' => $tables, 'error' => $error]);
    }

    public function export(Request $request)
    {
        [$tables, $f] = $this->figures($request);
        $key = (string)$request->query('table');
        abort_unless(isset($tables[$key]), 404);
        return $this->csv('real-estate-' . $key . '-' . $f['from'] . '_' . $f['to'] . '.csv', $tables[$key]['columns'], $tables[$key]['rows']);
    }

    /* ------------------------------------------------------------ monthly summaries (D17 +) */

    /** [kind, id, month, the choices [kind => [id => name]], the summary or null]. */
    private function summaryData(Request $request)
    {
        $db = app(Firestore::class);
        [$sectionId, $allowed] = $this->scope($db);
        $vis = function (array $d) use ($sectionId, $allowed) { return RealEstate::visible($d, $sectionId, $allowed); };
        $choices = ['agency' => [], 'owner' => [], 'tenant' => []];
        foreach ($db->query('re_agencies', [], [], 2000) as $a) {
            if ($vis($a['data'])) {
                $choices['agency'][$a['id']] = (string)($a['data']['name'] ?? $a['id']);
            }
        }
        $uids = ['owner' => [], 'tenant' => []];
        foreach ($db->query('re_properties', [], [], 10000) as $p) {
            if ($vis($p['data']) && preg_match(RealEstate::ID, (string)($p['data']['ownerId'] ?? ''))) {
                $uids['owner'][$p['data']['ownerId']] = true;
            }
        }
        foreach ($db->query('re_leases', [], [], 10000) as $l) {
            if ($vis($l['data']) && preg_match(RealEstate::ID, (string)($l['data']['tenantId'] ?? ''))) {
                $uids['tenant'][$l['data']['tenantId']] = true;
            }
        }
        foreach (['owner', 'tenant'] as $k) {
            foreach ($uids[$k] ? $db->getMany(array_map(function ($u) { return 'users/' . $u; }, array_keys($uids[$k]))) : [] as $doc) {
                if ($doc) {
                    $choices[$k][$doc['id']] = RealEstate::personName($doc['data'] + ['id' => $doc['id']]) ?: $doc['id'];
                }
            }
        }
        foreach ($choices as &$c) {
            asort($c, SORT_FLAG_CASE | SORT_STRING);
        }
        unset($c);
        $kind = in_array($request->query('kind'), ['agency', 'owner', 'tenant'], true) ? $request->query('kind') : 'owner';
        $id = (string)$request->query('id', '');
        $month = Rep::month((string)$request->query('month'))[0];
        $data = null;
        if (isset($choices[$kind][$id])) {
            $data = $kind === 'owner' ? Rep::ownerStatement($db, $id, $month) : ($kind === 'agency' ? Rep::agencySummary($db, $id, $month) : Rep::tenantSummary($db, $id, $month));
        }
        return [$kind, $id, $month, $choices, $data];
    }

    public function summary(Request $request)
    {
        $error = null;
        $kind = 'owner'; $id = ''; $month = Rep::month(null)[0]; $choices = ['agency' => [], 'owner' => [], 'tenant' => []]; $data = null;
        try {
            [$kind, $id, $month, $choices, $data] = $this->summaryData($request);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $months = Rep::months(36);
        return view('realestate.reports.summary', compact('kind', 'id', 'month', 'choices', 'data', 'months', 'error'));
    }

    public function summaryExport(Request $request)
    {
        [$kind, $id, $month, $choices, $data] = $this->summaryData($request);
        abort_unless($data !== null, 404);
        $tz = new \DateTimeZone('UTC');
        $at = function ($v) use ($tz) { return $v instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($v)->setTimezone($tz)->format('Y-m-d') : ''; };
        $T = function ($k) { return trans('lang.' . $k); };
        if ($kind === 'tenant') {
            $cols = [$T('re_property'), $T('re_rent_period'), $T('re_rep_paid_on'), $T('re_rep_how'), $T('re_rep_currency'), $T('re_rep_amount')];
            $rows = array_map(function ($r) use ($at) { return [$r['propertyTitle'] ?? '', $r['period'] ?? '', $at($r['paidAt'] ?? null), $r['paidVia'] ?? '', $r['currency'] ?? '', $r['amount'] ?? 0]; }, $data['paid']);
        } else {
            $cols = [$T('re_property'), $T('re_rent_period'), $T('re_rep_paid_on'), $T('re_rep_how'), $T('re_rep_currency'), $T('re_rep_amount'), $T('re_rep_commission'), $T('re_rep_fees'), $T('re_rep_repairs'), $T('re_rep_net')];
            $rows = array_map(function ($l) use ($at) { return [$l['propertyTitle'], $l['period'], $at($l['paidAt']), $l['via'], $l['currency'], $l['amount'], $l['commission'], $l['fee'], $l['repairs'], $l['net']]; }, $data['lines']);
        }
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $choices[$kind][$id] ?? $id);
        return $this->csv('real-estate-' . $kind . '-' . $name . '-' . $month . '.csv', $cols, $rows);
    }

    private function csv($filename, array $columns, array $rows)
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");   // byte-order mark: Excel reads it as UTF-8
        fputcsv($out, $columns);
        foreach ($rows as $r) {
            fputcsv($out, array_map(function ($v) { return $v === null ? '' : (string)$v; }, $r));
        }
        rewind($out);
        $body = stream_get_contents($out);
        fclose($out);
        return response($body, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="' . $filename . '"']);
    }
}
