<?php

namespace App\Http\Controllers;

use App\Finance\AuthAccounts;
use App\Finance\Firestore;
use App\Finance\Notifier;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use App\Helpers\Rental;
use Illuminate\Http\Request;

/**
 * Car Rental marketplace (point 79, R2) > Rental companies: the companies that post vehicles (rental_companies,
 * App\Helpers\Rental), as the transport companies: they sign up in the Store panel (or the admin creates one with its login:
 * users/{uid} role "rental_company", companyId), send their documents (Document Management, "Document for" = Rental company),
 * and the admin approves them (approved documents = verified), refuses with a reason, or suspends the company (isActive off: its
 * vehicles stop being shown). Here also: Spideli's commission for this company (R10: its own percentage, else the region's),
 * its listings, what it earned through Spideli and its withdrawals.
 */
class RentalCompanyController extends Controller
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
            $sectionId = Rental::currentSection(Rental::sections($db));
            $allowed = Regions::allowedIds();
            $regions = (new Regions($db))->all();
            foreach ($db->query(Rental::COMPANIES, [], [], 2000) as $r) {
                if (Rental::visible($r['data'], $sectionId, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $docs = Rental::docStates($db, array_column($rows, null, 'id'));   // the documents of each company (user, 22 Dec)
            foreach ($rows as $i => $r) {   // approved documents = verified (user, 22 Dec, as the stores)
                $rows[$i] = Rental::syncVerification($db, $r, $docs[$r['id']]);
            }
            $placeholder = Rental::placeholder($db);
            foreach ($db->query(Rental::LISTINGS, [['ownerType', '==', 'company']], [], 5000) as $p) {
                $c = (string)($p['data']['companyId'] ?? '');
                $routes[$c] = ($routes[$c] ?? 0) + 1;   // its listings
            }
            foreach ($db->query(Rental::BOOKINGS, [], [], 20000) as $b) {
                $c = (string)($b['data']['companyId'] ?? '');
                $bookings[$c] = ($bookings[$c] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.rm_read_error');
        }
        $status = in_array($request->query('status'), Rental::REVIEW, true) ? $request->query('status') : '';
        $counts = array_fill_keys(Rental::REVIEW, 0);
        foreach ($rows as $r) {
            $counts[Rental::verification($r)]++;
        }
        $total = count($rows);
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($status) { return Rental::verification($r) === $status; }));
        }
        usort($rows, function ($a, $b) { return strcasecmp($a['name'] ?? '', $b['name'] ?? ''); });
        return view('rental_market.companies.index', compact('rows', 'routes', 'bookings', 'docs', 'regions', 'status', 'counts', 'total', 'placeholder', 'error'));
    }

    public function create()
    {
        return view('rental_market.companies.form', $this->formData(null));
    }

    public function edit($id)
    {
        $company = $this->find($id);
        if (!$company) {
            return redirect()->route('rm.companies')->with('rm_error', trans('lang.rm_not_found'));
        }
        return view('rental_market.companies.form', $this->formData($company));
    }

    private function formData($company)
    {
        $db = app(Firestore::class);
        $sections = $regions = [];
        $error = null;
        try {
            $sections = Rental::sections($db);
            $regions = (new Regions($db))->visible(false);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.rm_read_error');
        }
        return ['row' => $company, 'sections' => $sections, 'regions' => $regions, 'error' => $error, 'currentSection' => Rental::currentSection($sections)];
    }

    private function find($id)
    {
        $doc = preg_match(Rental::ID, (string)$id) ? app(Firestore::class)->get(Rental::COMPANIES . '/' . $id) : null;
        if (!$doc || !Rental::visible($doc['data'], '', Regions::allowedIds())) {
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
            return redirect()->route('rm.companies')->with('rm_error', trans('lang.rm_not_found'));
        }
        return $this->save($request, $company);
    }

    private function save(Request $request, $old)
    {
        $rules = [
            'name' => 'required|string|max:120',
            'legalName' => 'nullable|string|max:160',
            'registrationNumber' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:2000',
            'logo' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
            'email' => 'required|email|max:160',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'address' => 'required|string|max:300',
            'city' => 'nullable|string|max:80',
            'sectionId' => ['required', 'string', 'regex:' . Rental::ID],
            'regionId' => ['required', 'string', 'regex:' . Rental::ID],
            // R10: Spideli's commission, the region's or this company's own percentage
            'commissionMode' => 'nullable|in:region,percentage',
            'commissionValue' => 'nullable|required_if:commissionMode,percentage|numeric|min:0|max:100',
        ];
        if (!$old) {
            $rules['loginEmail'] = 'required|email|max:160';
            $rules['password'] = 'required|string|min:8|max:64|confirmed';
            $rules['firstName'] = 'required|string|max:60';
            $rules['lastName'] = 'nullable|string|max:60';
        }
        $data = $request->validate($rules);
        $db = app(Firestore::class);
        if (!isset(Rental::sections($db)[$data['sectionId']])) {
            return back()->withInput()->with('rm_error', trans('lang.rm_section_not_rental'));
        }
        if (!isset((new Regions($db))->visible(false)[$data['regionId']])) {
            return back()->withInput()->with('rm_error', trans('lang.rm_region_not_allowed'));
        }
        $cc = '+' . ltrim($data['countryCode'], '+');
        $doc = [
            'name' => trim($data['name']),
            'legalName' => trim((string)($data['legalName'] ?? '')),
            'registrationNumber' => trim((string)($data['registrationNumber'] ?? '')),
            'description' => trim((string)($data['description'] ?? '')),
            'logo' => (string)($data['logo'] ?? ''),
            'email' => strtolower(trim($data['email'])),
            'phone' => ['countryCode' => $cc, 'phoneNumber' => preg_replace('/\s+/', '', $data['phoneNumber'])],
            'address' => trim($data['address']),
            'city' => trim((string)($data['city'] ?? '')),
            'sectionId' => $data['sectionId'],
            'regionId' => $data['regionId'],
            'isActive' => $request->boolean('isActive'),
            'updatedAt' => Value::serverTimestamp(),
        ];
        $mode = $data['commissionMode'] ?? null;
        if ($mode !== null || !$old) {
            $doc['adminCommission'] = $mode === 'percentage' ? ['percent' => RealEstate::num($data['commissionValue'])] : null;
        }
        if ($old) {
            $db->batch([$db->write('update', Rental::COMPANIES . '/' . $old['id'], $doc)]);
            return redirect()->route('rm.companies.show', $old['id'])->with('rm_ok', trans('lang.rm_company_saved'));
        }

        // a new company: its sign-in first (the e-mail must be free), then the company and its user in one batch
        $id = RealEstate::newId();
        $auth = app(AuthAccounts::class);
        try {
            $uid = $auth->create(strtolower(trim($data['loginEmail'])), $data['password'], trim($data['firstName'] . ' ' . ($data['lastName'] ?? '')));
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('rm_error', trans('lang.rm_account_failed'));
        }
        if ($uid === 'exists') {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('rm_error', trans('lang.rm_email_in_use'));
        }
        $doc += [
            'id' => $id, 'authorId' => $uid, 'verification' => ['status' => 'pending', 'reason' => ''], 'isDocumentVerify' => false,
            'documents' => Value::map([]), 'createdAt' => Value::serverTimestamp(), 'createdBy' => 'admin:' . (string)optional(auth()->user())->email,
        ];
        $user = [
            'id' => $uid, 'firstName' => trim($data['firstName']), 'lastName' => trim((string)($data['lastName'] ?? '')), 'email' => strtolower(trim($data['loginEmail'])),
            'countryCode' => $cc, 'phoneNumber' => preg_replace('/\s+/', '', $data['phoneNumber']), 'role' => 'rental_company', 'companyId' => $id,
            'regionId' => $data['regionId'], 'active' => true, 'wallet_amount' => 0, 'createdAt' => Value::serverTimestamp(), 'provider' => 'email', 'appIdentifier' => 'web',
        ];
        try {
            $db->batch([$db->write('set', Rental::COMPANIES . '/' . $id, $doc), $db->write('set', 'users/' . $uid, $user)]);
        } catch (\Throwable $e) {
            report($e);
            try {
                $auth->delete($uid);   // no company without its sign-in, nor a sign-in without its company
            } catch (\Throwable $e2) {
                report($e2);
            }
            return back()->withInput($request->except('password', 'password_confirmation'))->with('rm_error', trans('lang.rm_save_failed'));
        }
        return redirect()->route('rm.companies.show', $id)->with('rm_ok', trans('lang.rm_company_created'));
    }

    public function show($id)
    {
        $company = $this->find($id);
        if (!$company) {
            return redirect()->route('rm.companies')->with('rm_error', trans('lang.rm_not_found'));
        }
        $db = app(Firestore::class);
        $settings = Rental::settings($db, (string)($company['regionId'] ?? ''));
        $routes = $withdrawals = $bookings = [];
        $account = null;
        $regionName = $currency = '';
        $sold = ['count' => 0, 'amount' => 0.0, 'commission' => 0.0];
        try {
            foreach ($db->query(Rental::LISTINGS, [['companyId', '==', $company['id']]], [], 500) as $r) {
                if (($r['data']['ownerType'] ?? '') === 'company') {
                    $routes[] = $r['data'] + ['id' => $r['id']];   // its listings
                }
            }
            foreach ($db->query(Rental::WITHDRAWALS, [['companyId', '==', $company['id']]], [], 500) as $w) {
                $withdrawals[] = $w['data'] + ['id' => $w['id']];
            }
            usort($withdrawals, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
            foreach ($db->query(Rental::BOOKINGS, [['companyId', '==', $company['id']]], [], 20000) as $b) {
                if (($b['data']['paymentStatus'] ?? '') === 'settled') {   // paid to the company
                    $sold['count']++;
                    $sold['amount'] += (float)($b['data']['ownerEarning'] ?? 0);
                    $sold['commission'] += (float)($b['data']['commission'] ?? 0) + (float)($b['data']['extrasCommission'] ?? 0);
                }
            }
            $account = !empty($company['authorId']) && preg_match(Rental::ID, (string)$company['authorId']) ? ($db->get('users/' . $company['authorId'])['data'] ?? null) : null;
            $regions = new Regions($db);
            $regionName = $regions->name((string)($company['regionId'] ?? ''));
            $currency = (string)$regions->currencyOf((string)($company['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        $docState = ['rows' => [], 'complete' => false, 'missing' => [], 'pending' => 0, 'refused' => 0, 'approved' => 0, 'asked' => 0];
        try {
            $docState = Rental::docState($db, $company);   // Document Management, type "rental"
            $company = Rental::syncVerification($db, $company, $docState);
        } catch (\Throwable $e) {
            report($e);
        }
        $rate = Rental::rate($company, $settings);
        $placeholder = '';
        try {
            $placeholder = Rental::placeholder($db);
        } catch (\Throwable $e) {
            report($e);
        }
        return view('rental_market.companies.show', compact('company', 'settings', 'routes', 'withdrawals', 'account', 'regionName', 'currency', 'docState', 'rate', 'sold', 'placeholder'));
    }

    /**
     * Called by the shared document review page (Document Management, "rental") after each Approve / Refuse: the owner's company
     * follows its documents at once (Rental::syncVerification). JSON {ok, status}.
     */
    public function documentSync(Request $request)
    {
        $uid = (string)$request->input('uid');
        if (!preg_match(Rental::ID, $uid)) {
            return response()->json(['ok' => false], 422);
        }
        $db = app(Firestore::class);
        $rows = $db->query(Rental::COMPANIES, [['authorId', '==', $uid]], [], 5);
        if (!$rows) {
            return response()->json(['ok' => false], 404);
        }
        $company = $rows[0]['data'] + ['id' => $rows[0]['id']];
        $company = Rental::syncVerification($db, $company, Rental::docState($db, $company));
        return response()->json(['ok' => true, 'status' => Rental::verification($company)]);
    }

    /** Approve the company (every required document approved), refuse it with a reason, or set it back to pending. */
    public function verify(Request $request, $id)
    {
        $company = $this->find($id);
        if (!$company) {
            return redirect()->route('rm.companies')->with('rm_error', trans('lang.rm_not_found'));
        }
        $db = app(Firestore::class);
        $action = (string)$request->input('action');
        $reason = trim((string)$request->input('reason'));
        if ($action === 'approve' && !Rental::docState($db, $company)['complete']) {
            return redirect()->route('rm.companies.show', $id)->with('rm_error', trans('lang.rm_docs_incomplete'));
        }
        if ($action === 'refuse' && $reason === '') {
            return redirect()->route('rm.companies.show', $id)->with('rm_error', trans('lang.rm_reason_required'));
        }
        $status = ['approve' => 'approved', 'refuse' => 'refused', 'reset' => 'pending'][$action] ?? null;
        if (!$status) {
            return redirect()->route('rm.companies.show', $id)->with('rm_error', trans('lang.rm_not_found'));
        }
        $db->batch([$db->write('update', Rental::COMPANIES . '/' . $id, [
            'verification' => ['status' => $status, 'reason' => $status === 'refused' ? mb_substr($reason, 0, 300) : '', 'at' => Value::serverTimestamp(),
                'by' => (string)optional(auth()->user())->email],
            'isDocumentVerify' => $status === 'approved',
            'updatedAt' => Value::serverTimestamp(),
        ])]);
        if (in_array($status, ['approved', 'refused'], true) && !empty($company['authorId'])) {   // the company's login is told (push + e-mail)
            (new Notifier($db))->send((string)$company['authorId'], 'rm_company_' . $status, ['company' => (string)($company['name'] ?? ''), 'reason' => mb_substr($reason, 0, 300)],
                ['companyId' => (string)$id]);
        }
        return redirect()->route('rm.companies.show', $id)->with('rm_ok', trans('lang.rm_company_' . $status));
    }

    /** The Active switch (T1: suspend a company): POST value (1|0). JSON. */
    public function toggle(Request $request, $id)
    {
        $company = $this->find($id);
        if (!$company) {
            return response()->json(['ok' => false, 'message' => trans('lang.rm_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db = app(Firestore::class);
        $db->batch([$db->write('update', Rental::COMPANIES . '/' . $company['id'], ['isActive' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on, 'message' => trans('lang.rm_switch_' . ($on ? 'on' : 'off'), ['name' => $company['name'] ?? ''])]);
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
