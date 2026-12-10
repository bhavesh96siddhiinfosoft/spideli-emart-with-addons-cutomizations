<?php

namespace App\Http\Controllers;

use App\Finance\AuthAccounts;
use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use Illuminate\Http\Request;

/**
 * Real Estate (RE1, RE4) > Agencies. re_agencies/{id}: an agency of a Real Estate section and region, with its legal
 * details, logo, documents (documents.{key} {name, url, status, reason, ...}, the list asked by the region's settings)
 * and verification {status: pending|approved|refused, reason, at, by}; isDocumentVerify = approved (the green badge).
 * Its login (for the Real Estate panel, built later) is a Firebase sign-in + users/{uid} {role: "agency", agencyId};
 * its agents are users {role: "agency_agent", agencyId}, created by the agency in its panel.
 */
class RealEstateAgencyController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $error = null;
        $rows = [];
        $props = [];
        $regions = [];
        try {
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            $allowed = Regions::allowedIds();
            $regions = (new Regions($db))->all();
            foreach ($db->query('re_agencies', [], [], 2000) as $r) {
                if (RealEstate::visible($r['data'], $sectionId, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            foreach ($db->query('re_properties') as $p) {
                $a = (string)($p['data']['agencyId'] ?? '');
                $props[$a] = ($props[$a] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $status = in_array($request->query('status'), RealEstate::REVIEW, true) ? $request->query('status') : '';
        $counts = array_fill_keys(RealEstate::REVIEW, 0);
        foreach ($rows as $r) {
            $counts[$r['verification']['status'] ?? 'pending'] = ($counts[$r['verification']['status'] ?? 'pending'] ?? 0) + 1;
        }
        $total = count($rows);
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($status) { return ($r['verification']['status'] ?? 'pending') === $status; }));
        }
        usort($rows, function ($a, $b) { return strcasecmp($a['name'] ?? '', $b['name'] ?? ''); });
        return view('realestate.agencies.index', compact('rows', 'props', 'regions', 'status', 'counts', 'total', 'error'));
    }

    public function create()
    {
        return view('realestate.agencies.form', $this->formData(null));
    }

    public function edit($id)
    {
        $agency = $this->find($id);
        if (!$agency) {
            return redirect()->route('re.agencies')->with('re_error', trans('lang.re_not_found'));
        }
        return view('realestate.agencies.form', $this->formData($agency));
    }

    private function formData($agency)
    {
        $db = app(Firestore::class);
        $sections = [];
        $regions = [];
        $error = null;
        try {
            $sections = RealEstate::sections($db);
            $regions = (new Regions($db))->visible(false);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        return ['row' => $agency, 'sections' => $sections, 'regions' => $regions, 'error' => $error,
            'currentSection' => RealEstate::currentSection($sections)];
    }

    private function find($id)
    {
        $doc = preg_match(RealEstate::ID, (string)$id) ? app(Firestore::class)->get('re_agencies/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return null;
        }
        return $doc['data'] + ['id' => $doc['id']];
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function update(Request $request, $id)
    {
        $agency = $this->find($id);
        if (!$agency) {
            return redirect()->route('re.agencies')->with('re_error', trans('lang.re_not_found'));
        }
        return $this->save($request, $agency);
    }

    private function save(Request $request, $old)
    {
        $rules = [
            'name' => 'required|string|max:120',
            'legalName' => 'nullable|string|max:160',
            'registrationNumber' => 'nullable|string|max:80',
            'licenceNumber' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:2000',
            'logo' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'sectionId' => ['required', 'string', 'regex:' . RealEstate::ID],
            'regionId' => ['required', 'string', 'regex:' . RealEstate::ID],
            // the admin commission: the section's (global) or the agency's own (client, 8 Dec)
            'commissionMode' => 'nullable|in:section,percentage,fixed',
            'commissionValue' => 'nullable|required_if:commissionMode,percentage,fixed|numeric|min:0|max:100000000',
            // RE4 (client, 10 Dec, D14): the agency's management fee, % of the rent; set by the agency, the admin can correct it
            'managementFee' => 'nullable|numeric|min:0|max:100',
        ];
        if (!$old) {
            $rules['loginEmail'] = 'required|email|max:160';
            $rules['password'] = 'required|string|min:8|max:64|confirmed';
            $rules['firstName'] = 'required|string|max:60';
            $rules['lastName'] = 'nullable|string|max:60';
        }
        $data = $request->validate($rules);
        $mode = $data['commissionMode'] ?? null;   // missing: a new agency uses the section's, an edit keeps its own
        if ($mode === 'percentage' && (float)$data['commissionValue'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['commissionValue' => trans('lang.re_commission_percent_max')]);
        }
        $db = app(Firestore::class);
        if (!isset(RealEstate::sections($db)[$data['sectionId']])) {
            return back()->withInput()->with('re_error', trans('lang.re_section_not_real_estate'));
        }
        if (!isset((new Regions($db))->visible(false)[$data['regionId']])) {
            return back()->withInput()->with('re_error', trans('lang.re_region_not_allowed'));
        }
        $cc = '+' . ltrim($data['countryCode'], '+');
        $doc = [
            'name' => trim($data['name']),
            'legalName' => trim((string)($data['legalName'] ?? '')),
            'registrationNumber' => trim((string)($data['registrationNumber'] ?? '')),
            'licenceNumber' => trim((string)($data['licenceNumber'] ?? '')),
            'description' => trim((string)($data['description'] ?? '')),
            'logo' => (string)($data['logo'] ?? ''),
            'email' => strtolower(trim($data['email'])),
            'phone' => ['countryCode' => $cc, 'phoneNumber' => preg_replace('/\s+/', '', $data['phoneNumber'])],
            'address' => trim($data['address']),
            'city' => trim((string)($data['city'] ?? '')),
            'sectionId' => $data['sectionId'],
            'regionId' => $data['regionId'],
            'isActive' => $request->boolean('isActive'),
            'managementFee' => is_numeric($data['managementFee'] ?? null) ? round((float)$data['managementFee'], 2) : null,
            'updatedAt' => Value::serverTimestamp(),
        ];
        if ($mode !== null || !$old) {
            $doc['adminCommission'] = in_array($mode, RealEstate::COMMISSION_TYPES, true)
                ? ['type' => $mode, 'commission' => RealEstate::num($data['commissionValue'])] : null;
        }
        if ($old) {
            $db->batch([$db->write('update', 're_agencies/' . $old['id'], $doc)]);
            return redirect()->route('re.agencies.show', $old['id'])->with('re_ok', trans('lang.re_agency_saved'));
        }

        // a new agency: its sign-in first (the e-mail must be free), then the agency and its user in one batch
        $id = RealEstate::newId();
        $auth = app(AuthAccounts::class);
        try {
            $uid = $auth->create(strtolower(trim($data['loginEmail'])), $data['password'], trim($data['firstName'] . ' ' . ($data['lastName'] ?? '')));
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_account_failed'));
        }
        if ($uid === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_email_in_use'));
        }
        $doc += [
            'id' => $id,
            'authorId' => $uid,
            'verification' => ['status' => 'pending', 'reason' => ''],
            'isDocumentVerify' => false,
            'documents' => Value::map([]),
            'createdAt' => Value::serverTimestamp(),
            'createdBy' => 'admin:' . (string)optional(auth()->user())->email,
        ];
        $user = [
            'id' => $uid,
            'firstName' => trim($data['firstName']),
            'lastName' => trim((string)($data['lastName'] ?? '')),
            'email' => strtolower(trim($data['loginEmail'])),
            'countryCode' => $cc,
            'phoneNumber' => preg_replace('/\s+/', '', $data['phoneNumber']),
            'role' => 'agency',
            'agencyId' => $id,
            'regionId' => $data['regionId'],
            'active' => true,
            'createdAt' => Value::serverTimestamp(),
            'provider' => 'email',
            'appIdentifier' => 'web',
        ];
        try {
            $db->batch([$db->write('set', 're_agencies/' . $id, $doc), $db->write('set', 'users/' . $uid, $user)]);
        } catch (\Throwable $e) {
            report($e);
            try {
                $auth->delete($uid);   // no agency without its sign-in, nor a sign-in without its agency
            } catch (\Throwable $e2) {
                report($e2);
            }
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('re.agencies.show', $id)->with('re_ok', trans('lang.re_agency_created'));
    }

    public function show($id)
    {
        $agency = $this->find($id);
        if (!$agency) {
            return redirect()->route('re.agencies')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $settings = RealEstate::settings($db, (string)($agency['regionId'] ?? ''));
        $agents = [];
        $properties = [];
        $account = null;
        $section = null;
        $regionName = '';
        $currency = '';
        $types = [];
        $withdrawals = [];
        try {
            // its withdrawal requests (user, 9 Dec), the latest first
            foreach ($db->query('re_withdrawals', [['agencyId', '==', $agency['id']]]) as $w) {
                $withdrawals[] = $w['data'] + ['id' => $w['id']];
            }
            usort($withdrawals, function ($a, $b) {
                return (($b['createdAt'] ?? null) instanceof \DateTimeInterface ? $b['createdAt']->getTimestamp() : 0)
                    <=> (($a['createdAt'] ?? null) instanceof \DateTimeInterface ? $a['createdAt']->getTimestamp() : 0);
            });
            foreach ($db->query('users', [['agencyId', '==', $agency['id']]]) as $u) {
                $agents[] = $u['data'] + ['id' => $u['id']];
            }
            foreach ($db->query('re_properties', [['agencyId', '==', $agency['id']]]) as $p) {
                $properties[] = $p['data'] + ['id' => $p['id']];
            }
            foreach ($db->query('re_property_types') as $t) {
                $types[$t['id']] = $t['data'] + ['id' => $t['id']];
            }
            $section = !empty($agency['sectionId']) ? $db->get('sections/' . $agency['sectionId']) : null;
            $regions = new Regions($db);
            $regionName = $regions->name((string)($agency['regionId'] ?? ''));
            $currency = (string)$regions->currencyOf((string)($agency['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        $docState = RealEstate::docState($settings['agencyDocuments'], $agency['documents'] ?? []);
        $rate = RealEstate::commissionRate($agency, $section['data'] ?? null);
        return view('realestate.agencies.show', compact('agency', 'settings', 'agents', 'properties', 'section', 'regionName', 'docState', 'types', 'rate', 'currency', 'withdrawals'));
    }

    /** One document: approve, refuse with a reason, or upload one for the agency. */
    public function document(Request $request, $id, $key)
    {
        $agency = $this->find($id);
        if (!$agency || !preg_match('/^[a-z0-9_]{1,60}$/', (string)$key)) {
            return redirect()->route('re.agencies')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $settings = RealEstate::settings($db, (string)($agency['regionId'] ?? ''));
        $by = (string)optional(auth()->user())->email;
        $upd = RealEstate::docUpdate($settings['agencyDocuments'], (array)($agency['documents'] ?? []), $key,
            (string)$request->input('action'), (string)$request->input('url'), (string)$request->input('reason'), $by);
        if (is_string($upd)) {
            return redirect()->route('re.agencies.show', $id)->with('re_error', $upd);
        }
        $upd['updatedAt'] = Value::serverTimestamp();
        // a refused or new document takes back an approval given before
        if ($request->input('action') !== 'approve' && ($agency['verification']['status'] ?? '') === 'approved') {
            $upd['verification'] = ['status' => 'pending', 'reason' => '', 'at' => Value::serverTimestamp(), 'by' => $by];
            $upd['isDocumentVerify'] = false;
        }
        $db->batch([$db->write('update', 're_agencies/' . $id, $upd)]);
        return redirect()->route('re.agencies.show', $id)->with('re_ok', trans('lang.re_doc_saved'));
    }

    /** Approve the agency (every required document approved), refuse it with a reason, or set it back to pending. */
    public function verify(Request $request, $id)
    {
        $agency = $this->find($id);
        if (!$agency) {
            return redirect()->route('re.agencies')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $action = (string)$request->input('action');
        $reason = trim((string)$request->input('reason'));
        $settings = RealEstate::settings($db, (string)($agency['regionId'] ?? ''));
        if ($action === 'approve' && !RealEstate::docState($settings['agencyDocuments'], $agency['documents'] ?? [])['complete']) {
            return redirect()->route('re.agencies.show', $id)->with('re_error', trans('lang.re_docs_incomplete'));
        }
        if ($action === 'refuse' && $reason === '') {
            return redirect()->route('re.agencies.show', $id)->with('re_error', trans('lang.re_reason_required'));
        }
        $status = ['approve' => 'approved', 'refuse' => 'refused', 'reset' => 'pending'][$action] ?? null;
        if (!$status) {
            return redirect()->route('re.agencies.show', $id)->with('re_error', trans('lang.re_not_found'));
        }
        $db->batch([$db->write('update', 're_agencies/' . $id, [
            'verification' => ['status' => $status, 'reason' => $status === 'refused' ? mb_substr($reason, 0, 300) : '',
                'at' => Value::serverTimestamp(), 'by' => (string)optional(auth()->user())->email],
            'isDocumentVerify' => $status === 'approved',
            'updatedAt' => Value::serverTimestamp(),
        ])]);
        return redirect()->route('re.agencies.show', $id)->with('re_ok', trans('lang.re_agency_' . $status));
    }

    /** The Active switch of the list: POST value (1|0). JSON. */
    public function toggle(Request $request, $id)
    {
        $agency = $this->find($id);
        if (!$agency) {
            return response()->json(['ok' => false, 'message' => trans('lang.re_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db = app(Firestore::class);
        $db->batch([$db->write('update', 're_agencies/' . $agency['id'], ['isActive' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on,
            'message' => trans('lang.re_switch_' . ($on ? 'on' : 'off'), ['name' => $agency['name'] ?? ''])]);
    }
}
