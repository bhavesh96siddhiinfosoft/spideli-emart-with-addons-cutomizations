<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use Illuminate\Http\Request;

/**
 * Real Estate (RE1, RE8) > Property owners. re_owners/{uid}: a customer who asked to list properties (written by the
 * website / the app): uid, regionId, fullName, email, phone, documents.{key} (the list asked by the region's settings,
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
            foreach ($db->query('re_owners', [], [], 5000) as $r) {
                if (RealEstate::visible($r['data'], '', $allowed)) {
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
        } catch (\Throwable $e) {
            report($e);
        }
        $docState = RealEstate::docState($settings['ownerDocuments'], $owner['documents'] ?? []);
        return view('realestate.owners.show', compact('owner', 'user', 'settings', 'properties', 'types', 'regionName', 'docState'));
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
