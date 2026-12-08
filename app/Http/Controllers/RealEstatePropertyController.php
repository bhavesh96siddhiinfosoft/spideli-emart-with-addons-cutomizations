<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use Illuminate\Http\Request;

/**
 * Real Estate (RE2, RE3, RE7, RE8) > Properties. re_properties/{id} is written by the property owner (website / app)
 * or the agency (its panel); the admin reviews every new property (user's decision, 8 Dec) before it is published:
 * Publish (only when its owner is approved / its agency verified and the proof of ownership is there), Refuse with a
 * reason, Archive; and Featured. The proof of ownership is private: re_properties/{id}/private/ownership {url, type}.
 */
class RealEstatePropertyController extends Controller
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
        $types = [];
        $agencies = [];
        $owners = [];
        try {
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query('re_properties', [], [], 5000) as $r) {
                if (RealEstate::visible($r['data'], $sectionId, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            foreach ($db->query('re_property_types') as $t) {
                $types[$t['id']] = $t['data'] + ['id' => $t['id']];
            }
            foreach ($db->query('re_agencies') as $a) {
                $agencies[$a['id']] = $a['data'] + ['id' => $a['id']];
            }
            foreach ($db->query('users', [['isOwner', '==', true]]) as $o) {
                $owners[$o['id']] = $o['data'] + ['id' => $o['id']];
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $f = [
            'status' => in_array($request->query('status'), RealEstate::PROPERTY_STATUSES, true) ? $request->query('status') : '',
            'purpose' => in_array($request->query('purpose'), RealEstate::PURPOSES, true) ? $request->query('purpose') : '',
            'type' => isset($types[$request->query('type')]) ? $request->query('type') : '',
        ];
        $counts = array_fill_keys(RealEstate::PROPERTY_STATUSES, 0);
        foreach ($rows as $r) {
            $s = $r['status'] ?? 'draft';
            $counts[$s] = ($counts[$s] ?? 0) + 1;
        }
        $total = count($rows);
        $rows = array_values(array_filter($rows, function ($r) use ($f) {
            return ($f['status'] === '' || ($r['status'] ?? 'draft') === $f['status'])
                && ($f['purpose'] === '' || ($r['purpose'] ?? '') === $f['purpose'] || ($f['purpose'] !== 'both' && ($r['purpose'] ?? '') === 'both'))
                && ($f['type'] === '' || ($r['typeId'] ?? '') === $f['type']);
        }));
        usort($rows, function ($a, $b) {
            $pa = ($a['status'] ?? '') === 'pending' ? 0 : 1;
            $pb = ($b['status'] ?? '') === 'pending' ? 0 : 1;
            $ta = ($a['updatedAt'] ?? null) instanceof \DateTimeInterface ? $a['updatedAt']->getTimestamp() : 0;
            $tb = ($b['updatedAt'] ?? null) instanceof \DateTimeInterface ? $b['updatedAt']->getTimestamp() : 0;
            return $pa <=> $pb ?: $tb <=> $ta;
        });
        return view('realestate.properties.index', compact('rows', 'types', 'agencies', 'owners', 'f', 'counts', 'total', 'error'));
    }

    private function find($id)
    {
        $doc = preg_match(RealEstate::ID, (string)$id) ? app(Firestore::class)->get('re_properties/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return null;
        }
        return $doc['data'] + ['id' => $doc['id']];
    }

    /** [owner, agency, ownership proof] of a property. */
    private function related(Firestore $db, array $p)
    {
        $paths = ['re_properties/' . $p['id'] . '/private/ownership'];
        if (!empty($p['ownerId']) && preg_match(RealEstate::ID, $p['ownerId'])) {
            $paths[] = 'users/' . $p['ownerId'];
        }
        if (!empty($p['agencyId']) && preg_match(RealEstate::ID, $p['agencyId'])) {
            $paths[] = 're_agencies/' . $p['agencyId'];
        }
        $docs = $db->getMany($paths);
        $get = function ($path) use ($docs) {
            return !empty($docs[$path]) ? $docs[$path]['data'] + ['id' => $docs[$path]['id']] : null;
        };
        return [
            !empty($p['ownerId']) ? $get('users/' . $p['ownerId']) : null,
            !empty($p['agencyId']) ? $get('re_agencies/' . $p['agencyId']) : null,
            $get('re_properties/' . $p['id'] . '/private/ownership'),
        ];
    }

    public function show($id)
    {
        $p = $this->find($id);
        if (!$p) {
            return redirect()->route('re.properties')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $owner = $agency = $ownership = $type = null;
        $requests = [];
        $users = [];
        $regionName = '';
        try {
            [$owner, $agency, $ownership] = $this->related($db, $p);
            $t = !empty($p['typeId']) && preg_match(RealEstate::ID, $p['typeId']) ? $db->get('re_property_types/' . $p['typeId']) : null;
            $type = $t ? $t['data'] + ['id' => $t['id']] : null;
            foreach ($db->query('re_requests', [['propertyId', '==', $p['id']]]) as $r) {
                $requests[] = $r['data'] + ['id' => $r['id']];
            }
            [, , $users] = RealEstateController::names($db, array_merge($requests, [['ownerId' => $p['ownerId'] ?? '', 'agentId' => $p['agentId'] ?? '']]));
            $regionName = (new Regions($db))->name((string)($p['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        $blocker = RealEstate::publishBlocker($p, $owner, $agency, $ownership);
        return view('realestate.properties.show', compact('p', 'owner', 'agency', 'ownership', 'type', 'requests', 'users', 'regionName', 'blocker'));
    }

    /** The admin's review: publish, refuse (with a reason), archive, or back to review (pending). */
    public function review(Request $request, $id)
    {
        $p = $this->find($id);
        if (!$p) {
            return redirect()->route('re.properties')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $action = (string)$request->input('action');
        $reason = trim((string)$request->input('reason'));
        $by = (string)optional(auth()->user())->email;
        $status = ['publish' => 'published', 'refuse' => 'refused', 'archive' => 'archived', 'pending' => 'pending'][$action] ?? null;
        if (!$status) {
            return redirect()->route('re.properties.show', $id)->with('re_error', trans('lang.re_not_found'));
        }
        if ($status === 'published') {
            [$owner, $agency, $ownership] = $this->related($db, $p);
            $blocker = RealEstate::publishBlocker($p, $owner, $agency, $ownership);
            if ($blocker !== '') {
                return redirect()->route('re.properties.show', $id)->with('re_error', $blocker);
            }
        }
        if ($status === 'refused' && $reason === '') {
            return redirect()->route('re.properties.show', $id)->with('re_error', trans('lang.re_reason_required'));
        }
        $upd = [
            'status' => $status,
            'review' => ['status' => $status, 'reason' => $status === 'refused' ? mb_substr($reason, 0, 300) : '',
                'at' => Value::serverTimestamp(), 'by' => $by],
            'refusedReason' => $status === 'refused' ? mb_substr($reason, 0, 300) : '',
            'updatedAt' => Value::serverTimestamp(),
        ];
        if ($status === 'published' && empty($p['publishedAt'])) {
            $upd['publishedAt'] = Value::serverTimestamp();
        }
        if ($status !== 'published') {
            $upd['featured'] = false;
        }
        $db->batch([$db->write('update', 're_properties/' . $p['id'], $upd)]);
        return redirect()->route('re.properties.show', $id)->with('re_ok', trans('lang.re_property_' . $status));
    }

    /** The Featured switch (published properties only). JSON. */
    public function toggle(Request $request, $id)
    {
        $p = $this->find($id);
        if (!$p) {
            return response()->json(['ok' => false, 'message' => trans('lang.re_not_found')], 404);
        }
        $on = $request->boolean('value');
        if ($on && ($p['status'] ?? '') !== 'published') {
            return response()->json(['ok' => false, 'message' => trans('lang.re_featured_published_only')], 422);
        }
        $db = app(Firestore::class);
        $db->batch([$db->write('update', 're_properties/' . $p['id'], ['featured' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on,
            'message' => trans('lang.re_featured_' . ($on ? 'on' : 'off'), ['name' => $p['title'] ?? ''])]);
    }
}
