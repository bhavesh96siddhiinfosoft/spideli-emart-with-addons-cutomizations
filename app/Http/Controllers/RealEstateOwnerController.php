<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use Illuminate\Http\Request;

/**
 * Real Estate (RE1, RE8): the owners. In a Real Estate section the 3 owner menus (All / Approved / Approval Pending Owners)
 * list these instead of the delivery companies (user, 8 Dec). re_owners/{uid}: a customer who lists properties, created
 * by the admin here or by the customer on the website / app: uid, sectionId, regionId, firstName, lastName, fullName,
 * email, phone, address, city, isActive, documents.{key} (the list asked by the region's settings,
 * an ID document to start with), status pending|approved|refused, refusedReason, reviewedAt, reviewedBy,
 * isDocumentVerify, termsAcceptedAt, createdAt. The admin approves an owner once; each property is then reviewed too.
 */
class RealEstateOwnerController extends Controller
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
            $allowed = Regions::allowedIds();
            $regions = (new Regions($db))->all();
            // the owners of the Real Estate section chosen at the top (an owner with no section yet shows in every one)
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            foreach ($db->query('re_owners', [], [], 5000) as $r) {
                if (RealEstate::visible($r['data'], $sectionId, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            foreach ($db->query('re_properties') as $p) {
                $o = (string)($p['data']['ownerId'] ?? '');
                $props[$o] = ($props[$o] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $status = in_array($request->query('status'), RealEstate::REVIEW, true) ? $request->query('status') : '';
        $counts = array_fill_keys(RealEstate::REVIEW, 0);
        foreach ($rows as $r) {
            $s = $r['status'] ?? 'pending';
            $counts[$s] = ($counts[$s] ?? 0) + 1;
        }
        $total = count($rows);
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($status) { return ($r['status'] ?? 'pending') === $status; }));
        }
        usort($rows, function ($a, $b) {
            $pa = ($a['status'] ?? 'pending') === 'pending' ? 0 : 1;
            $pb = ($b['status'] ?? 'pending') === 'pending' ? 0 : 1;
            return $pa <=> $pb ?: strcasecmp($a['fullName'] ?? '', $b['fullName'] ?? '');
        });
        return view('realestate.owners.index', compact('rows', 'props', 'regions', 'status', 'counts', 'total', 'error'));
    }

    /* ------------------------------------------------------------------------------------- create / edit (8 Dec) */

    public function create()
    {
        return view('realestate.owners.form', $this->formData(null));
    }

    public function edit($id)
    {
        $owner = $this->find($id);
        if (!$owner) {
            return redirect()->route('re.owners')->with('re_error', trans('lang.re_not_found'));
        }
        return view('realestate.owners.form', $this->formData($owner));
    }

    private function formData($owner)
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
        return ['row' => $owner, 'sections' => $sections, 'regions' => $regions, 'error' => $error,
            'currentSection' => RealEstate::currentSection($sections)];
    }

    /**
     * The admin creates a Real Estate owner: a customer account (new Firebase sign-in + users/{uid} role customer, as
     * Customers > Create), or the existing customer with that e-mail, and its owner profile re_owners/{uid} (pending:
     * the documents are uploaded and approved on the owner's page).
     */
    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $db = app(Firestore::class);
        if ($err = $this->checkPlace($db, $data)) {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', $err);
        }
        $email = strtolower(trim($data['email']));
        $by = (string)optional(auth()->user())->email;
        $existing = $db->query('users', [['email', '==', $email]], [], 2);
        $uid = null;
        $newAccount = false;
        if ($existing) {
            $u = $existing[0];
            if (($u['data']['role'] ?? 'customer') !== 'customer') {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->with('re_error', trans('lang.re_email_other_role', ['role' => (string)($u['data']['role'] ?? '')]));
            }
            $uid = $u['id'];
            if ($db->get('re_owners/' . $uid)) {
                return redirect()->route('re.owners.show', $uid)->with('re_error', trans('lang.re_owner_exists'));
            }
        } else {
            if (strlen((string)($data['password'] ?? '')) < 8 || ($data['password'] ?? '') !== $request->input('password_confirmation')) {
                return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_owner_password_needed'));
            }
            $auth = app(\App\Finance\AuthAccounts::class);
            try {
                $uid = $auth->create($email, $data['password'], trim($data['firstName'] . ' ' . ($data['lastName'] ?? '')));
            } catch (\Throwable $e) {
                report($e);
                return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_account_failed'));
            }
            if ($uid === 'exists') {   // a sign-in without a Spideli profile: not ours to take over
                return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_email_in_use'));
            }
            $newAccount = true;
        }
        $writes = [$db->write('set', 're_owners/' . $uid, $this->ownerDoc($data) + [
            'uid' => $uid,
            'email' => $email,
            'documents' => Value::map([]),
            'status' => 'pending',
            'refusedReason' => '',
            'isDocumentVerify' => false,
            'createdAt' => Value::serverTimestamp(),
            'createdBy' => 'admin:' . $by,
        ])];
        if ($newAccount) {
            $writes[] = $db->write('set', 'users/' . $uid, [
                'id' => $uid,
                'firstName' => trim($data['firstName']),
                'lastName' => trim((string)($data['lastName'] ?? '')),
                'email' => $email,
                'countryCode' => '+' . ltrim($data['countryCode'], '+'),
                'phoneNumber' => preg_replace('/\s+/', '', $data['phoneNumber']),
                'profilePictureURL' => '',
                'role' => 'customer',
                'shippingAddress' => null,
                'active' => true,
                'createdAt' => Value::serverTimestamp(),
            ]);
        }
        try {
            $db->batch($writes);
        } catch (\Throwable $e) {
            report($e);
            if ($newAccount) {
                try {
                    app(\App\Finance\AuthAccounts::class)->delete($uid);
                } catch (\Throwable $e2) {
                    report($e2);
                }
            }
            return back()->withInput($request->except('password', 'password_confirmation'))->with('re_error', trans('lang.re_save_failed'));
        }
        return redirect()->route('re.owners.show', $uid)
            ->with('re_ok', trans($newAccount ? 'lang.re_owner_created' : 'lang.re_owner_created_existing'));
    }

    /** Edit the owner's profile (never the e-mail nor the login). */
    public function update(Request $request, $id)
    {
        $owner = $this->find($id);
        if (!$owner) {
            return redirect()->route('re.owners')->with('re_error', trans('lang.re_not_found'));
        }
        $data = $this->validated($request, false);
        $db = app(Firestore::class);
        if ($err = $this->checkPlace($db, $data)) {
            return back()->withInput()->with('re_error', $err);
        }
        $db->batch([$db->write('update', 're_owners/' . $owner['id'], $this->ownerDoc($data))]);
        return redirect()->route('re.owners.show', $owner['id'])->with('re_ok', trans('lang.re_owner_saved'));
    }

    private function validated(Request $request, $create)
    {
        $rules = [
            'firstName' => 'required|string|max:60',
            'lastName' => 'nullable|string|max:60',
            'countryCode' => ['required', 'string', 'max:6', 'regex:/^\+?[0-9]{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:20', 'regex:/^[0-9 ]{4,20}$/'],
            'sectionId' => ['required', 'string', 'regex:' . RealEstate::ID],
            'regionId' => ['required', 'string', 'regex:' . RealEstate::ID],
            'address' => 'nullable|string|max:300',
            'city' => 'nullable|string|max:80',
        ];
        if ($create) {
            $rules['email'] = 'required|email|max:160';
            $rules['password'] = 'nullable|string|max:64';
        }
        return $request->validate($rules);
    }

    /** '' or why the section / region cannot be used. */
    private function checkPlace(Firestore $db, array $data)
    {
        if (!isset(RealEstate::sections($db)[$data['sectionId']])) {
            return trans('lang.re_section_not_real_estate');
        }
        if (!isset((new Regions($db))->visible(false)[$data['regionId']])) {
            return trans('lang.re_region_not_allowed');
        }
        return '';
    }

    private function ownerDoc(array $data)
    {
        $first = trim($data['firstName']);
        $last = trim((string)($data['lastName'] ?? ''));
        return [
            'firstName' => $first,
            'lastName' => $last,
            'fullName' => trim($first . ' ' . $last),
            'phone' => ['countryCode' => '+' . ltrim($data['countryCode'], '+'), 'phoneNumber' => preg_replace('/\s+/', '', $data['phoneNumber'])],
            'sectionId' => $data['sectionId'],
            'regionId' => $data['regionId'],
            'address' => trim((string)($data['address'] ?? '')),
            'city' => trim((string)($data['city'] ?? '')),
            'updatedAt' => Value::serverTimestamp(),
        ];
    }

    /** The Active switch of the lists: an owner switched off cannot list new properties. JSON. */
    public function toggle(Request $request, $id)
    {
        $owner = $this->find($id);
        if (!$owner) {
            return response()->json(['ok' => false, 'message' => trans('lang.re_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db = app(Firestore::class);
        $db->batch([$db->write('update', 're_owners/' . $owner['id'], ['isActive' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on,
            'message' => trans('lang.re_switch_' . ($on ? 'on' : 'off'), ['name' => $owner['fullName'] ?? ''])]);
    }

    private function find($id)
    {
        $doc = preg_match(RealEstate::ID, (string)$id) ? app(Firestore::class)->get('re_owners/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return null;
        }
        return $doc['data'] + ['id' => $doc['id']];
    }

    public function show($id)
    {
        $owner = $this->find($id);
        if (!$owner) {
            return redirect()->route('re.owners')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $settings = RealEstate::settings($db, (string)($owner['regionId'] ?? ''));
        $user = null;
        $properties = [];
        $types = [];
        $regionName = '';
        try {
            $u = $db->get('users/' . $owner['id']);
            $user = $u ? $u['data'] + ['id' => $u['id']] : null;
            foreach ($db->query('re_properties', [['ownerId', '==', $owner['id']]]) as $p) {
                $properties[] = $p['data'] + ['id' => $p['id']];
            }
            foreach ($db->query('re_property_types') as $t) {
                $types[$t['id']] = $t['data'] + ['id' => $t['id']];
            }
            $regionName = (new Regions($db))->name((string)($owner['regionId'] ?? ''));
            $sectionName = RealEstate::sections($db)[$owner['sectionId'] ?? ''] ?? '';
        } catch (\Throwable $e) {
            report($e);
        }
        $sectionName = $sectionName ?? '';
        $docState = RealEstate::docState($settings['ownerDocuments'], $owner['documents'] ?? []);
        return view('realestate.owners.show', compact('owner', 'user', 'settings', 'properties', 'types', 'regionName', 'docState', 'sectionName'));
    }

    /** One document: approve, refuse with a reason, or upload one for the owner. */
    public function document(Request $request, $id, $key)
    {
        $owner = $this->find($id);
        if (!$owner || !preg_match('/^[a-z0-9_]{1,60}$/', (string)$key)) {
            return redirect()->route('re.owners')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $settings = RealEstate::settings($db, (string)($owner['regionId'] ?? ''));
        $by = (string)optional(auth()->user())->email;
        $upd = RealEstate::docUpdate($settings['ownerDocuments'], (array)($owner['documents'] ?? []), $key,
            (string)$request->input('action'), (string)$request->input('url'), (string)$request->input('reason'), $by);
        if (is_string($upd)) {
            return redirect()->route('re.owners.show', $id)->with('re_error', $upd);
        }
        $upd['updatedAt'] = Value::serverTimestamp();
        if ($request->input('action') !== 'approve' && ($owner['status'] ?? '') === 'approved') {
            $upd['status'] = 'pending';
            $upd['isDocumentVerify'] = false;
        }
        $db->batch([$db->write('update', 're_owners/' . $owner['id'], $upd)]);
        return redirect()->route('re.owners.show', $id)->with('re_ok', trans('lang.re_doc_saved'));
    }

    /** Approve the owner (every required document approved), refuse with a reason, or set back to pending. */
    public function verify(Request $request, $id)
    {
        $owner = $this->find($id);
        if (!$owner) {
            return redirect()->route('re.owners')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $action = (string)$request->input('action');
        $reason = trim((string)$request->input('reason'));
        $settings = RealEstate::settings($db, (string)($owner['regionId'] ?? ''));
        if ($action === 'approve' && !RealEstate::docState($settings['ownerDocuments'], $owner['documents'] ?? [])['complete']) {
            return redirect()->route('re.owners.show', $id)->with('re_error', trans('lang.re_docs_incomplete'));
        }
        if ($action === 'refuse' && $reason === '') {
            return redirect()->route('re.owners.show', $id)->with('re_error', trans('lang.re_reason_required'));
        }
        $status = ['approve' => 'approved', 'refuse' => 'refused', 'reset' => 'pending'][$action] ?? null;
        if (!$status) {
            return redirect()->route('re.owners.show', $id)->with('re_error', trans('lang.re_not_found'));
        }
        $db->batch([$db->write('update', 're_owners/' . $owner['id'], [
            'status' => $status,
            'refusedReason' => $status === 'refused' ? mb_substr($reason, 0, 300) : '',
            'isDocumentVerify' => $status === 'approved',
            'reviewedAt' => Value::serverTimestamp(),
            'reviewedBy' => (string)optional(auth()->user())->email,
            'updatedAt' => Value::serverTimestamp(),
        ])]);
        return redirect()->route('re.owners.show', $id)->with('re_ok', trans('lang.re_owner_' . $status));
    }
}
