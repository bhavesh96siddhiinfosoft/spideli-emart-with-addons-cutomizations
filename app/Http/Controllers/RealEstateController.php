<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use Illuminate\Http\Request;

/**
 * Spideli Real Estate (docs/REAL-ESTATE-SPEC.txt), admin phase 1: the section's dashboard, the settings per region
 * (re_settings/{regionId}) and the clients' requests (re_requests, read-only: the owner or the agency answers them).
 */
class RealEstateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** The dashboard of a Real Estate section (HomeController sends real-estate-service here). */
    public function dashboard($sectionId = null)
    {
        $db = app(Firestore::class);
        $error = null;
        $c = ['agencies' => 0, 'agenciesPending' => 0, 'owners' => 0, 'ownersPending' => 0, 'properties' => 0,
            'byStatus' => array_fill_keys(RealEstate::PROPERTY_STATUSES, 0), 'requests' => 0, 'requestsNew' => 0, 'requestsOverdue' => 0];
        $latest = [];
        $section = null;
        try {
            $sections = RealEstate::sections($db);
            $sectionId = isset($sections[$sectionId]) ? $sectionId : RealEstate::currentSection($sections);
            $section = $sectionId !== '' ? $db->get('sections/' . $sectionId) : null;
            $allowed = Regions::allowedIds();
            foreach ($db->query('re_agencies') as $r) {
                if (RealEstate::visible($r['data'], $sectionId, $allowed)) {
                    $c['agencies']++;
                    if (($r['data']['verification']['status'] ?? 'pending') === 'pending') {
                        $c['agenciesPending']++;
                    }
                }
            }
            // the existing owners (Owners menus) with Real Estate in their Section / Service details
            foreach ($db->query('users', [['isOwner', '==', true]]) as $r) {
                $u = $r['data'];
                if (RealEstate::isRealEstateOwner($u) && ($sectionId === '' || !is_array($u['sectionIds'] ?? null) || in_array($sectionId, $u['sectionIds'], true))) {
                    $c['owners']++;
                    if (!RealEstate::ownerApproved($u)) {
                        $c['ownersPending']++;
                    }
                }
            }
            foreach ($db->query('re_properties') as $r) {
                if (RealEstate::visible($r['data'], $sectionId, $allowed)) {
                    $c['properties']++;
                    $st = (string)($r['data']['status'] ?? 'draft');
                    $c['byStatus'][$st] = ($c['byStatus'][$st] ?? 0) + 1;
                    if ($st === 'pending') {
                        $latest[] = $r['data'] + ['id' => $r['id']];
                    }
                }
            }
            $settings = [];
            foreach ($db->query('re_requests') as $r) {
                if (!RealEstate::visible($r['data'], $sectionId, $allowed)) {
                    continue;
                }
                $c['requests']++;
                if (($r['data']['status'] ?? 'new') === 'new') {
                    $c['requestsNew']++;
                    $rid = (string)($r['data']['regionId'] ?? '');
                    $settings[$rid] = $settings[$rid] ?? RealEstate::settings($db, $rid);
                    if (self::overdue($r['data'], $settings[$rid])) {
                        $c['requestsOverdue']++;
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        usort($latest, function ($a, $b) {
            return self::ts($a['updatedAt'] ?? null) <=> self::ts($b['updatedAt'] ?? null);
        });
        return view('realestate.dashboard', ['c' => $c, 'latest' => array_slice($latest, 0, 10), 'section' => $section, 'error' => $error]);
    }

    /** A new request still unanswered after the region's number of days. */
    public static function overdue(array $req, array $settings)
    {
        if (($req['status'] ?? 'new') !== 'new' || !($req['createdAt'] ?? null) instanceof \DateTimeInterface) {
            return false;
        }
        return $req['createdAt']->getTimestamp() < time() - 86400 * (int)$settings['requestOverdueDays'];
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }

    /* ----------------------------------------------------------------------------------------------- settings */

    public function settings(Request $request)
    {
        $db = app(Firestore::class);
        $regions = [];
        $error = null;
        try {
            $regions = (new Regions($db))->visible(false);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $regionId = (string)$request->query('region', '');
        if (!isset($regions[$regionId])) {
            $regionId = (string)(array_key_first($regions) ?? '');
        }
        $settings = $regionId !== '' ? RealEstate::settings($db, $regionId) : RealEstate::defaultSettings() + ['saved' => false];
        return view('realestate.settings', ['regions' => $regions, 'regionId' => $regionId, 's' => $settings, 'error' => $error]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'regionId' => ['required', 'string', 'regex:' . RealEstate::ID],
            'maxPhotos' => 'required|integer|min:1|max:50',
            'requestOverdueDays' => 'required|integer|min:1|max:60',
            'estimateAnswerDays' => 'required|integer|min:1|max:60',
            'minWithdrawal' => 'nullable|numeric|min:0|max:1000000000',
            'mandateNoticeDays' => 'nullable|integer|min:0|max:365',
            'rentReminderDays' => 'nullable|integer|min:0|max:30',
            'rentLateDays' => 'nullable|integer|min:1|max:60',
            'ticketOverdueDays' => 'nullable|integer|min:1|max:60',
            'visitFeeCommissionPercent' => 'nullable|numeric|min:0|max:100',
            'agencyDocuments' => 'nullable|array|max:20',
            'agencyDocuments.*.name' => 'nullable|string|max:80',
            'agencyDocuments.*.key' => 'nullable|string|max:60',
            'ownershipProofs' => 'nullable|string|max:2000',
        ]);
        $db = app(Firestore::class);
        $regions = (new Regions($db))->visible(false);
        if (!isset($regions[$data['regionId']])) {
            return redirect()->route('re.settings')->with('re_error', trans('lang.re_region_not_allowed'));
        }
        $proofs = array_values(array_unique(array_filter(array_map(function ($l) { return mb_substr(trim($l), 0, 80); },
            preg_split('/\r\n|\r|\n/', (string)($data['ownershipProofs'] ?? ''))), 'strlen')));
        $doc = [
            'regionId' => $data['regionId'],
            'reviewProperties' => $request->boolean('reviewProperties'),
            'maxPhotos' => (int)$data['maxPhotos'],
            'requestOverdueDays' => (int)$data['requestOverdueDays'],
            'estimateAnswerDays' => (int)$data['estimateAnswerDays'],
            // the smallest withdrawal an agency may ask, in the region's currency (user, 9 Dec); empty = no minimum
            'minWithdrawal' => is_numeric($data['minWithdrawal'] ?? null) && (float)$data['minWithdrawal'] > 0 ? RealEstate::num(round((float)$data['minWithdrawal'], 2)) : null,
            // RE4 (client, 10 Dec): the notice, in days, before a property managed by an agency goes back to its owner
            'mandateNoticeDays' => isset($data['mandateNoticeDays']) ? (int)$data['mandateNoticeDays'] : RealEstate::settings($db, $data['regionId'])['mandateNoticeDays'],   // not sent: kept
            // RE5 (client, 10 Dec, D12): the rent reminder and the late notice; not sent: kept
            'rentReminderDays' => isset($data['rentReminderDays']) ? (int)$data['rentReminderDays'] : RealEstate::settings($db, $data['regionId'])['rentReminderDays'],
            'rentLateDays' => isset($data['rentLateDays']) ? (int)$data['rentLateDays'] : RealEstate::settings($db, $data['regionId'])['rentLateDays'],
            // RE5 repairs (R11): open tenant reports older than this are in red; not sent: kept
            'ticketOverdueDays' => isset($data['ticketOverdueDays']) ? (int)$data['ticketOverdueDays'] : RealEstate::settings($db, $data['regionId'])['ticketOverdueDays'],
            // F100 (V3): Spideli's % of a visit fee in this region; not sent: kept
            'visitFeeCommissionPercent' => isset($data['visitFeeCommissionPercent']) ? RealEstate::num(round((float)$data['visitFeeCommissionPercent'], 2)) : RealEstate::settings($db, $data['regionId'])['visitFeeCommissionPercent'],
            'agencyDocuments' => self::docRows($request->input('agencyDocuments', [])),
            'ownershipProofs' => array_slice($proofs, 0, 20),
            'updatedAt' => Value::serverTimestamp(),
            'updatedBy' => (string)optional(auth()->user())->email,
        ];
        $db->batch([$db->write('set', 're_settings/' . $data['regionId'], $doc)]);
        return redirect()->route('re.settings', ['region' => $data['regionId']])->with('re_ok', trans('lang.re_settings_saved'));
    }

    /** The document rows of the form: a key is made from the name, and an existing row keeps its key when renamed. */
    private static function docRows($rows)
    {
        $out = [];
        $seen = [];
        foreach (array_values((array)$rows) as $row) {
            $name = trim((string)($row['name'] ?? ''));
            if (!is_array($row) || $name === '') {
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

    /* ----------------------------------------------------------------------------------------------- requests */

    public function requests(Request $request)
    {
        $db = app(Firestore::class);
        $error = null;
        $rows = [];
        $properties = [];
        $agencies = [];
        $users = [];
        try {
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            $allowed = Regions::allowedIds();
            $settings = [];
            foreach ($db->query('re_requests', [], [], 2000) as $r) {
                $d = $r['data'] + ['id' => $r['id']];
                if (!RealEstate::visible($d, $sectionId, $allowed)) {
                    continue;
                }
                $rid = (string)($d['regionId'] ?? '');
                $settings[$rid] = $settings[$rid] ?? RealEstate::settings($db, $rid);
                $d['_overdue'] = self::overdue($d, $settings[$rid]);
                $rows[] = $d;
            }
            [$properties, $agencies, $users] = self::names($db, $rows);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $kind = in_array($request->query('kind'), RealEstate::REQUEST_KINDS, true) ? $request->query('kind') : '';
        $status = in_array($request->query('status'), RealEstate::REQUEST_STATUSES, true) ? $request->query('status') : '';
        $counts = ['all' => count($rows), 'new' => 0, 'overdue' => 0, 'reports' => 0];
        foreach ($rows as $d) {
            $counts['new'] += ($d['status'] ?? 'new') === 'new' ? 1 : 0;
            $counts['overdue'] += $d['_overdue'] ? 1 : 0;
            $counts['reports'] += \App\Helpers\RealEstateVisitFee::reportOpen($d) ? 1 : 0;   // F100: no-show reports to decide
        }
        if ($request->query('reports') === '1') {
            $rows = array_values(array_filter($rows, function ($d) { return \App\Helpers\RealEstateVisitFee::reportOpen($d); }));
        }
        $rows = array_values(array_filter($rows, function ($d) use ($kind, $status) {
            return ($kind === '' || ($d['kind'] ?? '') === $kind) && ($status === '' || ($d['status'] ?? 'new') === $status);
        }));
        usort($rows, function ($a, $b) {
            return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null);
        });
        return view('realestate.requests.index', compact('rows', 'properties', 'agencies', 'users', 'kind', 'status', 'counts', 'error'));
    }

    public function showRequest($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, $id) ? $db->get('re_requests/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('re.requests')->with('re_error', trans('lang.re_not_found'));
        }
        $req = $doc['data'] + ['id' => $doc['id']];
        [$properties, $agencies, $users] = self::names($db, [$req]);
        $settings = RealEstate::settings($db, (string)($req['regionId'] ?? ''));
        $req['_overdue'] = self::overdue($req, $settings);
        // a paid estimate: the agency must answer by this date, else the client is refunded (website step)
        // the deadline written at payment (answerBy), else paid / created + the region's days (paid estimate, user 9 Dec)
        $answerBy = ($req['kind'] ?? '') === 'estimate' ? \App\Helpers\RealEstateEstimate::answerBy($req, $settings['estimateAnswerDays']) : null;
        return view('realestate.requests.show', compact('req', 'properties', 'agencies', 'users', 'answerBy'));
    }

    /* ----------------------------------------------------------------------------------------------- F100 visit fees */

    /** A client's no-show report (V8): refund in full (the payee's share taken back) or close it. */
    public function visitReport(Request $request, $id)
    {
        $data = $request->validate(['decision' => 'required|in:refund,close', 'note' => 'nullable|string|max:300']);
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, $id) ? $db->get('re_requests/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('re.requests')->with('re_error', trans('lang.re_not_found'));
        }
        try {
            $res = \App\Helpers\RealEstateVisitFee::decideReport($db, $id, $data['decision'], (string)($data['note'] ?? ''), (string)optional(auth()->user())->email);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('re.requests.show', $id)->with('re_error', trans('lang.re_visit_action_failed'));
        }
        $msg = ['refunded' => 're_visit_report_done_refunded', 'closed' => 're_visit_report_done_closed', 'not_refundable' => 're_visit_report_not_refundable'][$res] ?? 're_visit_report_already';
        return redirect()->route('re.requests.show', $id)->with($res === 'refunded' || $res === 'closed' ? 're_ok' : 're_error', trans('lang.' . $msg));
    }

    /** P1: the commission owed on a visit fee paid outside Spideli is received. */
    public function visitCommission($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, $id) ? $db->get('re_requests/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('re.requests')->with('re_error', trans('lang.re_not_found'));
        }
        try {
            $res = \App\Helpers\RealEstateVisitFee::commissionReceived($db, $id, (string)optional(auth()->user())->email);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('re.requests.show', $id)->with('re_error', trans('lang.re_visit_action_failed'));
        }
        return redirect()->route('re.requests.show', $id)->with($res === 'received' ? 're_ok' : 're_error', trans($res === 'received' ? 'lang.re_visit_commission_done' : 'lang.re_visit_report_already'));
    }

    /** The properties, agencies and people named in some records: [properties, agencies, users] keyed by id. */
    public static function names(Firestore $db, array $rows)
    {
        $paths = [];
        foreach ($rows as $d) {
            foreach (['propertyId' => 're_properties', 'agencyId' => 're_agencies', 'clientId' => 'users', 'ownerId' => 'users', 'agentId' => 'users'] as $f => $col) {
                $v = (string)($d[$f] ?? '');
                if ($v !== '' && preg_match(RealEstate::ID, $v)) {
                    $paths[$col . '/' . $v] = true;
                }
            }
            $payee = (string)($d['visitFee']['payeeUid'] ?? '');   // F100: who receives the visit fee
            if ($payee !== '' && preg_match(RealEstate::ID, $payee)) {
                $paths['users/' . $payee] = true;
            }
        }
        $out = ['re_properties' => [], 're_agencies' => [], 'users' => []];
        foreach (array_chunk(array_keys($paths), 100) as $chunk) {
            foreach ($db->getMany($chunk) as $path => $doc) {
                if ($doc) {
                    [$col, $id] = explode('/', $path, 2);
                    $out[$col][$id] = $doc['data'] + ['id' => $id];
                }
            }
        }
        return [$out['re_properties'], $out['re_agencies'], $out['users']];
    }

    /** A person's name from users/{uid}. */
    public static function personName(array $u = null)
    {
        if (!$u) {
            return '';
        }
        $n = trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? ''));
        return $n !== '' ? $n : (string)($u['email'] ?? ($u['id'] ?? ''));
    }
}
