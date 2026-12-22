<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use App\Helpers\SimpleXlsx;
use App\Helpers\Travel;
use App\Helpers\TravelWithdrawal;
use Illuminate\Http\Request;

/**
 * Travel Management (client's answers 22 Dec, T1-T18 in docs/TRAVEL-PLAN.md): the dashboard of a Travel section, the routes
 * and departures (made by the companies and the daily job; read only), the bookings (read only: they are made on spideli.com,
 * in the app and at the companies' counters), the settings per region (Spideli's commission T9, the documents asked from the
 * companies, the tickets' default validity, how far ahead departures are made, the times' zone, the minimum withdrawal), the
 * companies' withdrawals (T2) and the Travel Report (under REPORT AND ANALYTICS: CSV, Excel, Print / PDF).
 */
class TravelController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** [section id, the admin's allowed regions, [regionId => name]] */
    private function scope($db)
    {
        $regions = [];
        foreach ((new Regions($db))->visible(false) as $id => $r) {
            $regions[$id] = (string)($r['name'] ?? $id);
        }
        return [Travel::currentSection(Travel::sections($db)), Regions::allowedIds(), $regions];
    }

    private function companies($db)
    {
        $out = [];
        foreach ($db->query(Travel::COMPANIES, [], [], 2000) as $r) {
            $out[$r['id']] = $r['data'] + ['id' => $r['id']];
        }
        return $out;
    }

    /* ------------------------------------------------------------------ dashboard */

    public function dashboard($sectionId = null)
    {
        $db = app(Firestore::class);
        $c = ['companies' => 0, 'pending' => 0, 'routes' => 0, 'departures' => 0, 'bookings' => 0, 'boarded' => 0, 'open' => 0, 'withdrawals' => 0];
        $money = [];
        $next = [];
        $error = null;
        try {
            [$sec, $allowed] = $this->scope($db);
            foreach ($this->companies($db) as $id => $co) {
                if (Travel::visible($co, $sec, $allowed)) {
                    $c['companies']++;
                    $c['pending'] += Travel::verification($co) === 'pending' ? 1 : 0;
                }
            }
            foreach ($db->query(Travel::ROUTES, [], [], 5000) as $r) {
                $c['routes'] += Travel::visible($r['data'], $sec, $allowed) && ($r['data']['active'] ?? false) === true ? 1 : 0;
            }
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            foreach ($db->query(Travel::DEPARTURES, [['status', '==', 'scheduled']], [], 5000) as $r) {
                if (Travel::visible($r['data'], $sec, $allowed) && ($r['data']['departAt'] ?? null) instanceof \DateTimeInterface && $r['data']['departAt'] > $now) {
                    $c['departures']++;
                    $next[$r['id']] = $r['data'] + ['id' => $r['id']];
                }
            }
            foreach ($db->query(Travel::BOOKINGS, [], [], 20000) as $r) {
                $b = $r['data'];
                if (!Travel::visible($b, $sec, $allowed)) {
                    continue;
                }
                $c['bookings']++;
                $st = Travel::bookingState($b);
                $c['boarded'] += $st === 'boarded' ? 1 : 0;
                $c['open'] += $st === 'open' ? 1 : 0;
                if (($b['channel'] ?? '') !== 'counter' && $st !== 'refunded') {
                    $cur = (string)($b['currency'] ?? '');
                    $money[$cur] = ($money[$cur] ?? 0) + (float)($b['commission'] ?? 0);
                }
            }
            $c['withdrawals'] = count(array_filter($db->query(Travel::WITHDRAWALS, [['status', '==', 'pending']], [], 2000), function ($r) use ($sec, $allowed) { return Travel::visible($r['data'], $sec, $allowed); }));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.tr_read_error');
        }
        uasort($next, function ($a, $b) { return self::ts($a['departAt'] ?? null) <=> self::ts($b['departAt'] ?? null); });
        return view('travel.dashboard', ['c' => $c, 'money' => $money, 'next' => array_slice($next, 0, 15, true), 'error' => $error]);
    }

    /* ------------------------------------------------------------------ routes, departures */

    public function routes()
    {
        $db = app(Firestore::class);
        $routes = $companies = [];
        $error = null;
        try {
            [$sec, $allowed] = $this->scope($db);
            $companies = $this->companies($db);
            foreach ($db->query(Travel::ROUTES, [], [], 5000) as $r) {
                if (Travel::visible($r['data'], $sec, $allowed)) {
                    $routes[] = $r['data'] + ['id' => $r['id']];
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.tr_read_error');
        }
        usort($routes, function ($a, $b) { return strcasecmp(Travel::place($a['from'] ?? '') . Travel::place($a['to'] ?? ''), Travel::place($b['from'] ?? '') . Travel::place($b['to'] ?? '')); });
        return view('travel.routes', compact('routes', 'companies', 'error'));
    }

    public function departures(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $companies = [];
        $error = null;
        [$from, $to] = CommoditiesController::dayRange((string)$request->query('from', ''), (string)$request->query('to', ''));
        $status = in_array($request->query('status'), Travel::DEPARTURE_STATUSES, true) ? $request->query('status') : '';
        try {
            [$sec, $allowed] = $this->scope($db);
            $companies = $this->companies($db);
            $where = $status !== '' ? [['status', '==', $status]] : [];
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            foreach ($db->query(Travel::DEPARTURES, $where, [], 10000) as $r) {
                $d = $r['data'];
                $at = $d['departAt'] ?? null;
                if (!Travel::visible($d, $sec, $allowed) || !$at instanceof \DateTimeInterface) {
                    continue;
                }
                if ($from ? ($at < $from || $at > $to) : ($status === '' && $at < $now->modify('-1 day'))) {
                    continue;   // no date chosen: from yesterday on
                }
                $rows[] = $d + ['id' => $r['id']];
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.tr_read_error');
        }
        usort($rows, function ($a, $b) { return self::ts($a['departAt'] ?? null) <=> self::ts($b['departAt'] ?? null); });
        return view('travel.departures', ['rows' => array_slice($rows, 0, 2000), 'companies' => $companies, 'status' => $status,
            'from' => $from ? $from->format('Y-m-d') : '', 'to' => $to ? $to->format('Y-m-d') : '', 'error' => $error]);
    }

    /* ------------------------------------------------------------------ bookings */

    public function bookings(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $companies = [];
        $error = null;
        $f = ['status' => in_array($request->query('status'), Travel::BOOKING_STATUSES, true) ? $request->query('status') : '',
            'channel' => in_array($request->query('channel'), Travel::CHANNELS, true) ? $request->query('channel') : '',
            'company' => preg_match(Travel::ID, (string)$request->query('company')) ? (string)$request->query('company') : ''];
        [$from, $to] = CommoditiesController::dayRange((string)$request->query('from', ''), (string)$request->query('to', ''));
        $f += ['from' => $from ? $from->format('Y-m-d') : '', 'to' => $to ? $to->format('Y-m-d') : ''];
        try {
            [$sec, $allowed] = $this->scope($db);
            $companies = $this->companies($db);
            foreach ($db->query(Travel::BOOKINGS, [], [], 20000) as $r) {
                $b = $r['data'];
                if (!Travel::visible($b, $sec, $allowed) || ($f['status'] !== '' && Travel::bookingState($b) !== $f['status']) || ($f['channel'] !== '' && ($b['channel'] ?? '') !== $f['channel'])
                    || ($f['company'] !== '' && ($b['companyId'] ?? '') !== $f['company'])
                    || ($from && (!(($b['createdAt'] ?? null) instanceof \DateTimeInterface) || $b['createdAt'] < $from || $b['createdAt'] > $to))) {
                    continue;
                }
                $rows[$r['id']] = $b + ['id' => $r['id']];
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.tr_read_error');
        }
        uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return view('travel.bookings.index', compact('rows', 'companies', 'f', 'error'));
    }

    public function booking($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(Travel::ID, (string)$id) ? $db->get(Travel::BOOKINGS . '/' . $id) : null;
        if (!$doc || !Travel::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('tr.bookings')->with('tr_error', trans('lang.tr_not_found'));
        }
        $b = $doc['data'] + ['id' => $id];
        $dep = preg_match(Travel::ID, (string)($b['departureId'] ?? '')) ? ($db->get(Travel::DEPARTURES . '/' . $b['departureId'])['data'] ?? null) : null;
        $company = preg_match(Travel::ID, (string)($b['companyId'] ?? '')) ? ($db->get(Travel::COMPANIES . '/' . $b['companyId'])['data'] ?? null) : null;
        $customer = preg_match(Travel::ID, (string)($b['customerId'] ?? '')) ? ($db->get('users/' . $b['customerId'])['data'] ?? null) : null;
        return view('travel.bookings.show', compact('b', 'dep', 'company', 'customer'));
    }

    /* ------------------------------------------------------------------ settings per region */

    public function settings(Request $request)
    {
        $db = app(Firestore::class);
        $regions = (new Regions($db))->visible(false);
        $regionId = isset($regions[(string)$request->query('region')]) ? (string)$request->query('region') : (string)(array_key_first($regions) ?? '');
        $s = $regionId !== '' ? Travel::settings($db, $regionId) : Travel::clean([]);
        return view('travel.settings', ['regions' => $regions, 'regionId' => $regionId, 's' => $s, 'zones' => \DateTimeZone::listIdentifiers()]);
    }

    public function settingsSave(Request $request)
    {
        $data = $request->validate([
            'regionId' => ['required', 'string', 'regex:' . Travel::ID],
            'commissionType' => 'required|in:percentage,fixed',
            'commissionValue' => 'required|numeric|min:0|max:100000000',
            'validityDays' => 'required|integer|min:1|max:730',
            'departuresAheadDays' => 'required|integer|min:1|max:180',
            'minWithdrawal' => 'nullable|numeric|min:0|max:100000000',
            'timezone' => 'nullable|string|max:64',
            'companyDocuments' => 'nullable|array|max:20',
            'companyDocuments.*.name' => 'nullable|string|max:80',
            'companyDocuments.*.key' => 'nullable|string|max:60',
        ]);
        if ($data['commissionType'] === 'percentage' && (float)$data['commissionValue'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['commissionValue' => trans('lang.tr_percent_max')]);
        }
        $tz = (string)($data['timezone'] ?? '');
        if ($tz !== '' && !in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['timezone' => trans('lang.tr_timezone_invalid')]);
        }
        $db = app(Firestore::class);
        if (!isset((new Regions($db))->visible(false)[$data['regionId']])) {
            return redirect()->route('tr.settings')->with('tr_error', trans('lang.tr_region_not_allowed'));
        }
        $db->batch([$db->write('set', Travel::SETTINGS . '/' . $data['regionId'], [
            'regionId' => $data['regionId'],
            'commission' => ['type' => $data['commissionType'], 'commission' => RealEstate::num($data['commissionValue'])],
            'validityDays' => (int)$data['validityDays'],
            'departuresAheadDays' => (int)$data['departuresAheadDays'],
            'minWithdrawal' => is_numeric($data['minWithdrawal'] ?? null) && (float)$data['minWithdrawal'] > 0 ? RealEstate::num($data['minWithdrawal']) : null,
            'timezone' => $tz,
            'companyDocuments' => self::docRows($request->input('companyDocuments', [])),
            'updatedAt' => Value::serverTimestamp(),
            'updatedBy' => (string)optional(auth()->user())->email,
        ])]);
        return redirect()->route('tr.settings', ['region' => $data['regionId']])->with('tr_ok', trans('lang.tr_settings_saved'));
    }

    /** The document rows of the form (as the Real Estate settings): a key from the name, an existing row keeps its key. */
    private static function docRows($rows)
    {
        $out = [];
        $seen = [];
        foreach (array_values((array)$rows) as $row) {
            $name = is_array($row) ? trim((string)($row['name'] ?? '')) : '';
            if ($name === '') {
                continue;
            }
            $key = preg_match('/^[a-z0-9_]{1,60}$/', (string)($row['key'] ?? '')) ? $row['key'] : RealEstate::key($name);
            $base = $key;
            for ($i = 2; isset($seen[$key]); $i++) {
                $key = $base . '_' . $i;
            }
            $seen[$key] = true;
            $out[] = ['key' => $key, 'name' => mb_substr($name, 0, 80), 'required' => !empty($row['required'])];
        }
        return $out;
    }

    /* ------------------------------------------------------------------ withdrawals (T2) */

    public function withdrawals(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $companies = [];
        $error = null;
        try {
            [$sec, $allowed] = $this->scope($db);
            $companies = $this->companies($db);
            foreach ($db->query(Travel::WITHDRAWALS, [], [], 2000) as $r) {
                if (Travel::visible($r['data'], $sec, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.tr_read_error');
        }
        $status = in_array($request->query('status'), TravelWithdrawal::STATUSES, true) ? $request->query('status') : '';
        $pending = count(array_filter($rows, function ($d) { return ($d['status'] ?? '') === 'pending'; }));
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($d) use ($status) { return ($d['status'] ?? '') === $status; }));
        }
        usort($rows, function ($a, $b) {
            return (($a['status'] ?? '') === 'pending' ? 0 : 1) <=> (($b['status'] ?? '') === 'pending' ? 0 : 1) ?: self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null);
        });
        return view('travel.withdrawals', compact('rows', 'companies', 'status', 'pending', 'error'));
    }

    public function withdrawalAccept(Request $request, $id)
    {
        return $this->decide($request, $id, 'accept');
    }

    public function withdrawalReject(Request $request, $id)
    {
        return $this->decide($request, $id, 'reject');
    }

    private function decide(Request $request, $id, $action)
    {
        if (!preg_match('/^trw_[0-9]+_[a-z0-9]{10}$/', (string)$id)) {
            return redirect()->route('tr.withdrawals')->with('tr_error', trans('lang.tr_not_found'));
        }
        $db = app(Firestore::class);
        $by = (string)optional(auth()->user())->email;
        try {
            $err = $action === 'accept' ? TravelWithdrawal::accept($db, $id, $request->input('reference'), $request->input('note'), $by)
                : TravelWithdrawal::reject($db, $id, $request->input('note'), $by);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('tr.withdrawals')->with('tr_error', trans('lang.tr_save_failed'));
        }
        if ($err !== '') {
            return redirect()->route('tr.withdrawals')->with('tr_error', $err);
        }
        return redirect()->route('tr.withdrawals')->with('tr_ok', trans($action === 'accept' ? 'lang.tr_wd_accepted' : 'lang.tr_wd_rejected'));
    }

    /* ------------------------------------------------------------------ the Travel Report (REPORT AND ANALYTICS) */

    /** The report's tables for a period and a region: [title => [header, rows...]]. Bookings by their date; departures by theirs. */
    public static function reportTables($db, $sec, array $allowed, $region, \DateTimeInterface $from, \DateTimeInterface $to, array $companies)
    {
        $in = function ($at) use ($from, $to) { return $at instanceof \DateTimeInterface && $at >= $from && $at <= $to; };
        $byCompany = $byStatus = $money = [];
        $moves = $boarded = 0;
        foreach ($db->query(Travel::BOOKINGS, [], [], 50000) as $r) {
            $b = $r['data'];
            if (!Travel::visible($b, $sec, $allowed) || ($region !== '' && ($b['regionId'] ?? '') !== $region) || !$in($b['createdAt'] ?? null)) {
                continue;
            }
            $cid = (string)($b['companyId'] ?? '');
            $st = Travel::bookingState($b);
            $counter = ($b['channel'] ?? '') === 'counter';
            $x = &$byCompany[$cid];
            $x = ($x ?? []) + ['bookings' => 0, 'passengers' => 0, 'paid' => 0.0, 'commission' => 0.0, 'share' => 0.0, 'counter' => 0];
            $x['bookings']++;
            $x['passengers'] += count((array)($b['passengers'] ?? [])) ?: 1;
            $x['counter'] += $counter ? 1 : 0;
            if (!$counter && $st !== 'refunded') {
                $x['paid'] += (float)($b['amount'] ?? 0);
                $x['commission'] += (float)($b['commission'] ?? 0);
                $x['share'] += (float)($b['companyShare'] ?? 0);
            }
            unset($x);
            $byStatus[$st] = ($byStatus[$st] ?? 0) + 1;
            $moves += count((array)($b['history'] ?? []));
            $boarded += $st === 'boarded' ? 1 : 0;
            if (!$counter) {
                $cur = (string)($b['currency'] ?? '');
                $money[$cur] = $money[$cur] ?? ['paid' => 0.0, 'commission' => 0.0, 'share' => 0.0, 'refunded' => 0.0];
                if ($st === 'refunded') {
                    $money[$cur]['refunded'] += (float)($b['refunded'] ?? $b['amount'] ?? 0);
                } else {
                    $money[$cur]['paid'] += (float)($b['amount'] ?? 0);
                    $money[$cur]['commission'] += (float)($b['commission'] ?? 0);
                    $money[$cur]['share'] += (float)($b['companyShare'] ?? 0);
                }
            }
        }
        $byRoute = [];
        foreach ($db->query(Travel::DEPARTURES, [], [], 50000) as $r) {
            $d = $r['data'];
            if (!Travel::visible($d, $sec, $allowed) || ($region !== '' && ($d['regionId'] ?? '') !== $region) || !$in($d['departAt'] ?? null) || ($d['status'] ?? '') === 'cancelled') {
                continue;
            }
            $k = (string)($d['routeId'] ?? '');
            $y = &$byRoute[$k];
            $y = ($y ?? []) + ['name' => Travel::place($d['from'] ?? '') . ' → ' . Travel::place($d['to'] ?? ''), 'company' => (string)($d['companyId'] ?? ''), 'departures' => 0, 'seats' => 0, 'sold' => 0];
            $y['departures']++;
            $y['seats'] += array_sum(array_map(function ($c) { return (int)($c['seats'] ?? 0); }, (array)($d['classes'] ?? [])));
            $y['sold'] += array_sum(array_map('intval', (array)($d['booked'] ?? [])));
            unset($y);
        }
        $cname = function ($id) use ($companies) { return (string)($companies[$id]['name'] ?? $id); };
        $t = [];
        $rows = [[trans('lang.tr_company'), trans('lang.tr_booking_plural'), trans('lang.tr_passengers'), trans('lang.tr_amount_paid'), trans('lang.tr_commission_taken'), trans('lang.tr_company_share'), trans('lang.tr_counter_bookings')]];
        foreach ($byCompany as $cid => $x) {
            $rows[] = [$cname($cid), $x['bookings'], $x['passengers'], RealEstate::num(round($x['paid'], 2)), RealEstate::num(round($x['commission'], 2)), RealEstate::num(round($x['share'], 2)), $x['counter']];
        }
        $t[trans('lang.tr_rep_by_company')] = $rows;
        $rows = [[trans('lang.tr_route'), trans('lang.tr_company'), trans('lang.tr_departure_plural'), trans('lang.tr_seats_offered'), trans('lang.tr_seats_sold'), trans('lang.tr_fill_rate')]];
        foreach ($byRoute as $y) {
            $rows[] = [$y['name'], $cname($y['company']), $y['departures'], $y['seats'], $y['sold'], $y['seats'] ? round($y['sold'] * 100 / $y['seats'], 1) : 0];
        }
        $t[trans('lang.tr_rep_by_route')] = $rows;
        $rows = [[trans('lang.status'), trans('lang.tr_rep_count')]];
        foreach ($byStatus as $st => $n) {
            $rows[] = [trans('lang.tr_booking_' . $st), $n];
        }
        $t[trans('lang.tr_rep_by_status')] = $rows;
        $t[trans('lang.tr_rep_activity')] = [[trans('lang.tr_rep_figure'), trans('lang.tr_rep_value')],
            [trans('lang.tr_rep_boardings'), $boarded], [trans('lang.tr_rep_moves'), $moves]];
        $rows = [[trans('lang.tr_currency'), trans('lang.tr_amount_paid'), trans('lang.tr_commission_taken'), trans('lang.tr_company_share'), trans('lang.tr_refunded')]];
        foreach ($money as $cur => $m) {
            $rows[] = [$cur, RealEstate::num(round($m['paid'], 2)), RealEstate::num(round($m['commission'], 2)), RealEstate::num(round($m['share'], 2)), RealEstate::num(round($m['refunded'], 2))];
        }
        $t[trans('lang.tr_rep_money')] = $rows;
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
            $tables = self::reportTables($db, $sec, $allowed, $region, $from, $to, $this->companies($db));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.tr_read_error');
        }
        return view('travel.reports', ['tables' => $tables, 'regions' => $regions, 'region' => $region, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'),
            'xlsx' => SimpleXlsx::available(), 'error' => $error]);
    }

    public function reportsExport(Request $request, $format)
    {
        $db = app(Firestore::class);
        [$sec, $allowed, $regions] = $this->scope($db);
        [$from, $to, $region] = $this->reportInput($request, $regions);
        $tables = self::reportTables($db, $sec, $allowed, $region, $from, $to, $this->companies($db));
        $name = 'travel-report-' . $from->format('Y-m-d') . '-' . $to->format('Y-m-d');
        if ($format === 'xlsx') {
            $bytes = SimpleXlsx::build($tables);
            if ($bytes === null) {
                return back()->with('tr_error', trans('lang.com_xlsx_unavailable'));
            }
            return response($bytes, 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="' . $name . '.xlsx"']);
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
        return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="' . $name . '.csv"']);
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
