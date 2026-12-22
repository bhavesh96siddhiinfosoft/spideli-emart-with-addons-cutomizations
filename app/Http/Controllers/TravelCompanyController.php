<?php

namespace App\Http\Controllers;

use App\Finance\AuthAccounts;
use App\Finance\Firestore;
use App\Finance\Notifier;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use App\Helpers\Travel;
use Illuminate\Http\Request;

/**
 * Travel (T1) > Transport companies: the companies that sell tickets (tr_companies, App\Helpers\Travel), as the Real Estate
 * agencies: they sign up in the Store panel (or the admin creates one with its login: users/{uid} role "transport_company",
 * companyId), send their documents (the region's list, Travel > Settings), and the admin approves each document and the
 * company (verification approved = isDocumentVerify), refuses it with a reason, or suspends it (isActive off). Here also:
 * Spideli's commission for this company (T9: its own percentage or fixed amount, else the region's), its fees and the
 * tickets' validity (T13, set by the company; the admin can correct them), its routes, bookings and withdrawals.
 */
class TravelCompanyController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $error = null;
        $rows = $routes = $bookings = $docs = [];
        $regions = [];
        $placeholder = '';
        try {
            $sectionId = Travel::currentSection(Travel::sections($db));
            $allowed = Regions::allowedIds();
            $regions = (new Regions($db))->all();
            foreach ($db->query(Travel::COMPANIES, [], [], 2000) as $r) {
                if (Travel::visible($r['data'], $sectionId, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $docs = Travel::docStates($db, array_column($rows, null, 'id'));   // the documents of each company (user, 22 Dec)
            foreach ($rows as $i => $r) {   // approved documents = verified (user, 22 Dec, as the stores)
                $rows[$i] = Travel::syncVerification($db, $r, $docs[$r['id']]);
            }
            $placeholder = Travel::placeholder($db);
            foreach ($db->query(Travel::ROUTES, [], [], 5000) as $p) {
                $c = (string)($p['data']['companyId'] ?? '');
                $routes[$c] = ($routes[$c] ?? 0) + 1;
            }
            foreach ($db->query(Travel::BOOKINGS, [], [], 20000) as $b) {
                $c = (string)($b['data']['companyId'] ?? '');
                $bookings[$c] = ($bookings[$c] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.tr_read_error');
        }
        $status = in_array($request->query('status'), Travel::REVIEW, true) ? $request->query('status') : '';
        $counts = array_fill_keys(Travel::REVIEW, 0);
        foreach ($rows as $r) {
            $counts[Travel::verification($r)]++;
        }
        $total = count($rows);
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($status) { return Travel::verification($r) === $status; }));
        }
        usort($rows, function ($a, $b) { return strcasecmp($a['name'] ?? '', $b['name'] ?? ''); });
        return view('travel.companies.index', compact('rows', 'routes', 'bookings', 'docs', 'regions', 'status', 'counts', 'total', 'placeholder', 'error'));
    }

    public function create()
    {
        return view('travel.companies.form', $this->formData(null));
    }

    public function edit($id)
    {
        $company = $this->find($id);
        if (!$company) {
            return redirect()->route('tr.companies')->with('tr_error', trans('lang.tr_not_found'));
        }
        return view('travel.companies.form', $this->formData($company));
    }

    private function formData($company)
    {
        $db = app(Firestore::class);
        $sections = $regions = [];
        $error = null;
        try {
            $sections = Travel::sections($db);
            $regions = (new Regions($db))->visible(false);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.tr_read_error');
        }
        return ['row' => $company, 'sections' => $sections, 'regions' => $regions, 'error' => $error, 'currentSection' => Travel::currentSection($sections)];
    }

    private function find($id)
    {
        $doc = preg_match(Travel::ID, (string)$id) ? app(Firestore::class)->get(Travel::COMPANIES . '/' . $id) : null;
        if (!$doc || !Travel::visible($doc['data'], '', Regions::allowedIds())) {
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
        $company = $this->find($id);
        if (!$company) {
            return redirect()->route('tr.companies')->with('tr_error', trans('lang.tr_not_found'));
        }
        return $this->save($request, $company);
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
            'sectionId' => ['required', 'string', 'regex:' . Travel::ID],
            'regionId' => ['required', 'string', 'regex:' . Travel::ID],
            // T9: Spideli's commission, the region's or this company's own (percentage or fixed amount)
            'commissionMode' => 'nullable|in:region,percentage,fixed',
            'commissionValue' => 'nullable|required_if:commissionMode,percentage,fixed|numeric|min:0|max:100000000',
            // T13: set by the company in the Store panel; the admin can correct them
            'rebookingFeeType' => 'nullable|in:percentage,fixed',
            'rebookingFeeValue' => 'nullable|numeric|min:0|max:100000000',
            'rescheduleFeeType' => 'nullable|in:percentage,fixed',
            'rescheduleFeeValue' => 'nullable|numeric|min:0|max:100000000',
            'validityDays' => 'nullable|integer|min:1|max:730',
        ];
        if (!$old) {
            $rules['loginEmail'] = 'required|email|max:160';
            $rules['password'] = 'required|string|min:8|max:64|confirmed';
            $rules['firstName'] = 'required|string|max:60';
            $rules['lastName'] = 'nullable|string|max:60';
        }
        $data = $request->validate($rules);
        foreach (['commission' => 'commissionMode', 'rebookingFee' => 'rebookingFeeType', 'rescheduleFee' => 'rescheduleFeeType'] as $k => $typeField) {
            $valueField = $k === 'commission' ? 'commissionValue' : $k . 'Value';
            if (($data[$typeField] ?? null) === 'percentage' && (float)($data[$valueField] ?? 0) > 100) {
                throw \Illuminate\Validation\ValidationException::withMessages([$valueField => trans('lang.tr_percent_max')]);
            }
        }
        $db = app(Firestore::class);
        if (!isset(Travel::sections($db)[$data['sectionId']])) {
            return back()->withInput()->with('tr_error', trans('lang.tr_section_not_travel'));
        }
        if (!isset((new Regions($db))->visible(false)[$data['regionId']])) {
            return back()->withInput()->with('tr_error', trans('lang.tr_region_not_allowed'));
        }
        $fee = function ($type, $value) {
            return in_array($type, Travel::COMMISSION_TYPES, true) && is_numeric($value) ? ['type' => $type, 'value' => RealEstate::num($value)] : null;
        };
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
            'rebookingFee' => $fee($data['rebookingFeeType'] ?? null, $data['rebookingFeeValue'] ?? null),
            'rescheduleFee' => $fee($data['rescheduleFeeType'] ?? null, $data['rescheduleFeeValue'] ?? null),
            'validityDays' => is_numeric($data['validityDays'] ?? null) ? (int)$data['validityDays'] : null,
            'updatedAt' => Value::serverTimestamp(),
        ];
        $mode = $data['commissionMode'] ?? null;
        if ($mode !== null || !$old) {
            $doc['adminCommission'] = in_array($mode, Travel::COMMISSION_TYPES, true) ? ['type' => $mode, 'commission' => RealEstate::num($data['commissionValue'])] : null;
        }
        if ($old) {
            $db->batch([$db->write('update', Travel::COMPANIES . '/' . $old['id'], $doc)]);
            return redirect()->route('tr.companies.show', $old['id'])->with('tr_ok', trans('lang.tr_company_saved'));
        }

        // a new company: its sign-in first (the e-mail must be free), then the company and its user in one batch
        $id = RealEstate::newId();
        $auth = app(AuthAccounts::class);
        try {
            $uid = $auth->create(strtolower(trim($data['loginEmail'])), $data['password'], trim($data['firstName'] . ' ' . ($data['lastName'] ?? '')));
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('tr_error', trans('lang.tr_account_failed'));
        }
        if ($uid === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('tr_error', trans('lang.tr_email_in_use'));
        }
        $doc += [
            'id' => $id, 'authorId' => $uid, 'verification' => ['status' => 'pending', 'reason' => ''], 'isDocumentVerify' => false,
            'documents' => Value::map([]), 'createdAt' => Value::serverTimestamp(), 'createdBy' => 'admin:' . (string)optional(auth()->user())->email,
        ];
        $user = [
            'id' => $uid, 'firstName' => trim($data['firstName']), 'lastName' => trim((string)($data['lastName'] ?? '')), 'email' => strtolower(trim($data['loginEmail'])),
            'countryCode' => $cc, 'phoneNumber' => preg_replace('/\s+/', '', $data['phoneNumber']), 'role' => 'transport_company', 'companyId' => $id,
            'regionId' => $data['regionId'], 'active' => true, 'wallet_amount' => 0, 'createdAt' => Value::serverTimestamp(), 'provider' => 'email', 'appIdentifier' => 'web',
        ];
        try {
            $db->batch([$db->write('set', Travel::COMPANIES . '/' . $id, $doc), $db->write('set', 'users/' . $uid, $user)]);
        } catch (\Throwable $e) {
            report($e);
            try {
                $auth->delete($uid);   // no company without its sign-in, nor a sign-in without its company
            } catch (\Throwable $e2) {
                report($e2);
            }
            return back()->withInput($request->except('password', 'password_confirmation'))->with('tr_error', trans('lang.tr_save_failed'));
        }
        return redirect()->route('tr.companies.show', $id)->with('tr_ok', trans('lang.tr_company_created'));
    }

    public function show($id)
    {
        $company = $this->find($id);
        if (!$company) {
            return redirect()->route('tr.companies')->with('tr_error', trans('lang.tr_not_found'));
        }
        $db = app(Firestore::class);
        $settings = Travel::settings($db, (string)($company['regionId'] ?? ''));
        $routes = $withdrawals = $bookings = [];
        $account = null;
        $regionName = $currency = '';
        $sold = ['count' => 0, 'amount' => 0.0, 'commission' => 0.0];
        try {
            foreach ($db->query(Travel::ROUTES, [['companyId', '==', $company['id']]], [], 500) as $r) {
                $routes[] = $r['data'] + ['id' => $r['id']];
            }
            foreach ($db->query(Travel::WITHDRAWALS, [['companyId', '==', $company['id']]], [], 500) as $w) {
                $withdrawals[] = $w['data'] + ['id' => $w['id']];
            }
            usort($withdrawals, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
            foreach ($db->query(Travel::BOOKINGS, [['companyId', '==', $company['id']]], [], 20000) as $b) {
                if (($b['data']['channel'] ?? '') !== 'counter' && Travel::bookingState($b['data']) !== 'refunded') {
                    $sold['count']++;
                    $sold['amount'] += (float)($b['data']['amount'] ?? 0);
                    $sold['commission'] += (float)($b['data']['commission'] ?? 0);
                }
            }
            $account = !empty($company['authorId']) && preg_match(Travel::ID, (string)$company['authorId']) ? ($db->get('users/' . $company['authorId'])['data'] ?? null) : null;
            $regions = new Regions($db);
            $regionName = $regions->name((string)($company['regionId'] ?? ''));
            $currency = (string)$regions->currencyOf((string)($company['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        $docState = ['rows' => [], 'complete' => false, 'missing' => [], 'pending' => 0, 'refused' => 0, 'approved' => 0, 'asked' => 0];
        try {
            $docState = Travel::docState($db, $company);   // Document Management, type "travel" (user, 22 Dec)
            $company = Travel::syncVerification($db, $company, $docState);
        } catch (\Throwable $e) {
            report($e);
        }
        $rate = Travel::rate($company, $settings);
        $placeholder = '';
        try {
            $placeholder = Travel::placeholder($db);
        } catch (\Throwable $e) {
            report($e);
        }
        return view('travel.companies.show', compact('company', 'settings', 'routes', 'withdrawals', 'account', 'regionName', 'currency', 'docState', 'rate', 'sold', 'placeholder'));
    }

    /**
     * Called by the shared document review page (Document Management, "travel") after each Approve / Refuse: the owner's company
     * follows its documents at once (Travel::syncVerification). JSON {ok, status}.
     */
    public function documentSync(Request $request)
    {
        $uid = (string)$request->input('uid');
        if (!preg_match(Travel::ID, $uid)) {
            return response()->json(['ok' => false], 422);
        }
        $db = app(Firestore::class);
        $rows = $db->query(Travel::COMPANIES, [['authorId', '==', $uid]], [], 5);
        if (!$rows) {
            return response()->json(['ok' => false], 404);
        }
        $company = $rows[0]['data'] + ['id' => $rows[0]['id']];
        $company = Travel::syncVerification($db, $company, Travel::docState($db, $company));
        return response()->json(['ok' => true, 'status' => Travel::verification($company)]);
    }

    /** Approve the company (every required document approved), refuse it with a reason, or set it back to pending. */
    public function verify(Request $request, $id)
    {
        $company = $this->find($id);
        if (!$company) {
            return redirect()->route('tr.companies')->with('tr_error', trans('lang.tr_not_found'));
        }
        $db = app(Firestore::class);
        $action = (string)$request->input('action');
        $reason = trim((string)$request->input('reason'));
        if ($action === 'approve' && !Travel::docState($db, $company)['complete']) {
            return redirect()->route('tr.companies.show', $id)->with('tr_error', trans('lang.tr_docs_incomplete'));
        }
        if ($action === 'refuse' && $reason === '') {
            return redirect()->route('tr.companies.show', $id)->with('tr_error', trans('lang.tr_reason_required'));
        }
        $status = ['approve' => 'approved', 'refuse' => 'refused', 'reset' => 'pending'][$action] ?? null;
        if (!$status) {
            return redirect()->route('tr.companies.show', $id)->with('tr_error', trans('lang.tr_not_found'));
        }
        $db->batch([$db->write('update', Travel::COMPANIES . '/' . $id, [
            'verification' => ['status' => $status, 'reason' => $status === 'refused' ? mb_substr($reason, 0, 300) : '', 'at' => Value::serverTimestamp(),
                'by' => (string)optional(auth()->user())->email],
            'isDocumentVerify' => $status === 'approved',
            'updatedAt' => Value::serverTimestamp(),
        ])]);
        if (in_array($status, ['approved', 'refused'], true) && !empty($company['authorId'])) {   // the company's login is told (push + e-mail)
            (new Notifier($db))->send((string)$company['authorId'], 'tr_company_' . $status, ['company' => (string)($company['name'] ?? ''), 'reason' => mb_substr($reason, 0, 300)],
                ['companyId' => (string)$id]);
        }
        return redirect()->route('tr.companies.show', $id)->with('tr_ok', trans('lang.tr_company_' . $status));
    }

    /** The Active switch (T1: suspend a company): POST value (1|0). JSON. */
    public function toggle(Request $request, $id)
    {
        $company = $this->find($id);
        if (!$company) {
            return response()->json(['ok' => false, 'message' => trans('lang.tr_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db = app(Firestore::class);
        $db->batch([$db->write('update', Travel::COMPANIES . '/' . $company['id'], ['isActive' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on, 'message' => trans('lang.tr_switch_' . ($on ? 'on' : 'off'), ['name' => $company['name'] ?? ''])]);
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
