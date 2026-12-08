<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\Carpool;
use Illuminate\Http\Request;

/**
 * Spideli Carpool, admin: the drivers' cars (carpool_vehicles, added in the app from the existing Car Make / Car Model
 * catalogue and the Carpool section's Vehicle Types): approve, or refuse with a reason. A car must be approved before it
 * can be used for a ride (the app checks status == "approved").
 */
class CarpoolVehicleController extends Controller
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
        $users = [];
        try {
            $allowed = Regions::allowedIds();
            foreach ($db->query('carpool_vehicles', [], [], 5000) as $r) {
                if (Carpool::visible($r['data'], '', $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $users = CarpoolRideController::users($db, array_column($rows, 'userId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        $status = in_array($request->query('status'), Carpool::VEHICLE_STATUSES, true) ? $request->query('status') : '';
        $counts = array_fill_keys(Carpool::VEHICLE_STATUSES, 0);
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
            return $pa <=> $pb ?: strcasecmp($a['plateNumber'] ?? '', $b['plateNumber'] ?? '');
        });
        return view('carpool.vehicles.index', compact('rows', 'users', 'status', 'counts', 'total', 'error'));
    }

    public function show($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(Carpool::ID, (string)$id) ? $db->get('carpool_vehicles/' . $id) : null;
        if (!$doc || !Carpool::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('cp.vehicles')->with('cp_error', trans('lang.cp_not_found'));
        }
        $v = $doc['data'] + ['id' => $doc['id']];
        $owner = null;
        $type = null;
        try {
            $u = preg_match(Carpool::ID, (string)($v['userId'] ?? '')) ? $db->get('users/' . $v['userId']) : null;
            $owner = $u ? $u['data'] + ['id' => $u['id']] : null;
            $t = preg_match(Carpool::ID, (string)($v['vehicleTypeId'] ?? '')) ? $db->get('vehicle_type/' . $v['vehicleTypeId']) : null;
            $type = $t ? $t['data'] + ['id' => $t['id']] : null;
        } catch (\Throwable $e) {
            report($e);
        }
        return view('carpool.vehicles.show', compact('v', 'owner', 'type'));
    }

    /** Approve, refuse (reason required) or back to pending. */
    public function review(Request $request, $id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(Carpool::ID, (string)$id) ? $db->get('carpool_vehicles/' . $id) : null;
        if (!$doc || !Carpool::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('cp.vehicles')->with('cp_error', trans('lang.cp_not_found'));
        }
        $status = ['approve' => 'approved', 'refuse' => 'refused', 'reset' => 'pending'][(string)$request->input('action')] ?? null;
        $reason = trim((string)$request->input('reason'));
        if (!$status) {
            return redirect()->route('cp.vehicles.show', $id)->with('cp_error', trans('lang.cp_not_found'));
        }
        if ($status === 'refused' && $reason === '') {
            return redirect()->route('cp.vehicles.show', $id)->with('cp_error', trans('lang.cp_reason_required'));
        }
        $db->batch([$db->write('update', 'carpool_vehicles/' . $id, [
            'status' => $status,
            'refusedReason' => $status === 'refused' ? mb_substr($reason, 0, 300) : '',
            'reviewedAt' => Value::serverTimestamp(),
            'reviewedBy' => (string)optional(auth()->user())->email,
            'updatedAt' => Value::serverTimestamp(),
        ])]);
        return redirect()->route('cp.vehicles.show', $id)->with('cp_ok', trans('lang.cp_vehicle_' . $status));
    }
}
