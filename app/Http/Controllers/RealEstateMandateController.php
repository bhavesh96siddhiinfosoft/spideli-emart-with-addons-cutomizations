<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\RealEstate;
use App\Helpers\RealEstateMandate as M;
use Illuminate\Http\Request;

/**
 * Real Estate > Mandates (RE4, client's answers 10 Dec; spec R7): owners hand properties to agencies. The owner asks and
 * the agency accepts or refuses in the Store panel; either gives notice there. The admin follows them here, corrects the
 * fee (D14) and can end a mandate at once (the property goes back to the owner). App\Helpers\RealEstateMandate.
 */
class RealEstateMandateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $agencies = $owners = [];
        $error = null;
        try {
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query(M::COLLECTION, [], [], 3000) as $r) {
                $d = $r['data'] + ['id' => $r['id']];
                if (RealEstate::visible($d, $sectionId, $allowed)) {
                    $rows[] = $d;
                }
            }
            [$agencies, $owners] = self::people($db, $rows);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $status = in_array($request->query('status'), M::STATUSES, true) ? $request->query('status') : '';
        $counts = array_count_values(array_map(function ($d) { return M::state($d); }, $rows));
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($d) use ($status) { return M::state($d) === $status; }));
        }
        usort($rows, function ($a, $b) {   // waiting for the agency first, then the newest
            return (M::state($a) === 'requested' ? 0 : 1) <=> (M::state($b) === 'requested' ? 0 : 1)
                ?: self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null);
        });
        return view('realestate.mandates.index', compact('rows', 'agencies', 'owners', 'status', 'counts', 'error'));
    }

    public function show($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, (string)$id) ? $db->get(M::COLLECTION . '/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('re.mandates')->with('re_error', trans('lang.re_not_found'));
        }
        $m = $doc['data'] + ['id' => $id];
        [$agencies, $owners] = self::people($db, [$m]);
        $property = preg_match(RealEstate::ID, (string)($m['propertyId'] ?? '')) ? $db->get('re_properties/' . $m['propertyId']) : null;
        $settings = RealEstate::settings($db, (string)($m['regionId'] ?? ''));
        return view('realestate.mandates.show', ['m' => $m, 'agency' => $agencies[$m['agencyId'] ?? ''] ?? null, 'owner' => $owners[$m['ownerId'] ?? ''] ?? null,
            'property' => $property ? $property['data'] + ['id' => $property['id']] : null, 'noticeDays' => $settings['mandateNoticeDays']]);
    }

    /** D14: the admin corrects the fee of an open mandate (a reason is kept in the history). */
    public function fee(Request $request, $id)
    {
        $data = $request->validate(['feePercent' => 'required|numeric|min:0|max:100', 'reason' => 'nullable|string|max:300']);
        $ok = M::correctFee(app(Firestore::class), $id, $data['feePercent'], (string)($data['reason'] ?? ''), 'admin:' . (string)optional(auth()->user())->email);
        return redirect()->route('re.mandates.show', $id)->with($ok ? 're_ok' : 're_error', trans($ok ? 'lang.re_mandate_fee_saved' : 'lang.re_mandate_not_open'));
    }

    /** The admin ends a running mandate at once (no notice): the property goes back to its owner. A reason is required. */
    public function end(Request $request, $id)
    {
        $reason = trim((string)$request->input('reason'));
        if ($reason === '') {
            return redirect()->route('re.mandates.show', $id)->with('re_error', trans('lang.re_reason_required'));
        }
        $ok = M::end(app(Firestore::class), $id, 'admin:' . (string)optional(auth()->user())->email, $reason);
        return redirect()->route('re.mandates.show', $id)->with($ok ? 're_ok' : 're_error', trans($ok ? 'lang.re_mandate_ended' : 'lang.re_mandate_not_running'));
    }

    /** The agencies and owners of the rows: [agencies by id, owners (users) by id]. */
    private static function people($db, array $rows)
    {
        $pick = function ($field) use ($rows) {
            return array_values(array_unique(array_filter(array_map(function ($d) use ($field) { return (string)($d[$field] ?? ''); }, $rows),
                function ($x) { return preg_match(RealEstate::ID, $x); })));
        };
        $agencies = $owners = [];
        foreach ($db->getMany(array_map(function ($x) { return 're_agencies/' . $x; }, $pick('agencyId'))) as $doc) {
            if ($doc) {
                $agencies[$doc['id']] = $doc['data'] + ['id' => $doc['id']];
            }
        }
        foreach ($db->getMany(array_map(function ($x) { return 'users/' . $x; }, $pick('ownerId'))) as $doc) {
            if ($doc) {
                $owners[$doc['id']] = $doc['data'] + ['id' => $doc['id']];
            }
        }
        return [$agencies, $owners];
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
