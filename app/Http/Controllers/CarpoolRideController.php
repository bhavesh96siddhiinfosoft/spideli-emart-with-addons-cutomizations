<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\Carpool;
use Illuminate\Http\Request;

/**
 * Spideli Carpool, admin: the rides (carpool_rides, published by drivers in the app) and the bookings
 * (carpool_bookings, a passenger's seats, paid at booking by the website server). The admin follows them and may cancel
 * a ride or one booking: paid seats are refunded to the passenger's main wallet (Carpool::cancelRide / refundBooking).
 */
class CarpoolRideController extends Controller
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
            $sectionId = Carpool::currentSection(Carpool::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query('carpool_rides', [], [], 5000) as $r) {
                if (Carpool::visible($r['data'], $sectionId, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $users = self::users($db, array_column($rows, 'driverId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        $status = in_array($request->query('status'), Carpool::RIDE_STATUSES, true) ? $request->query('status') : '';
        $driver = preg_match(Carpool::ID, (string)$request->query('driver')) ? (string)$request->query('driver') : '';
        $counts = array_fill_keys(Carpool::RIDE_STATUSES, 0);
        foreach ($rows as $r) {
            $s = $r['status'] ?? 'published';
            $counts[$s] = ($counts[$s] ?? 0) + 1;
        }
        $total = count($rows);
        $rows = array_values(array_filter($rows, function ($r) use ($status, $driver) {
            return ($status === '' || ($r['status'] ?? 'published') === $status) && ($driver === '' || ($r['driverId'] ?? '') === $driver);
        }));
        usort($rows, function ($a, $b) { return self::ts($b['departureAt'] ?? null) <=> self::ts($a['departureAt'] ?? null); });
        return view('carpool.rides.index', compact('rows', 'users', 'status', 'driver', 'counts', 'total', 'error'));
    }

    public function show($id)
    {
        $ride = $this->find($id);
        if (!$ride) {
            return redirect()->route('cp.rides')->with('cp_error', trans('lang.cp_not_found'));
        }
        $db = app(Firestore::class);
        $bookings = [];
        $users = [];
        $vehicle = null;
        try {
            foreach ($db->query('carpool_bookings', [['rideId', '==', $ride['id']]], [], 500) as $b) {
                $bookings[] = $b['data'] + ['id' => $b['id']];
            }
            $users = self::users($db, array_merge([$ride['driverId'] ?? ''], array_column($bookings, 'passengerId')));
            if (preg_match(Carpool::ID, (string)($ride['vehicleId'] ?? ''))) {
                $v = $db->get('carpool_vehicles/' . $ride['vehicleId']);
                $vehicle = $v ? $v['data'] + ['id' => $v['id']] : null;
            }
        } catch (\Throwable $e) {
            report($e);
        }
        usort($bookings, function ($a, $b) { return self::ts($a['createdAt'] ?? null) <=> self::ts($b['createdAt'] ?? null); });
        return view('carpool.rides.show', compact('ride', 'bookings', 'users', 'vehicle'));
    }

    /** Cancels the ride (a reason is required); paid seats go back to the passengers' wallets. */
    public function cancel(Request $request, $id)
    {
        $ride = $this->find($id);
        if (!$ride) {
            return redirect()->route('cp.rides')->with('cp_error', trans('lang.cp_not_found'));
        }
        if (in_array($ride['status'] ?? '', ['completed', 'cancelled'], true)) {
            return redirect()->route('cp.rides.show', $id)->with('cp_error', trans('lang.cp_ride_closed'));
        }
        $reason = trim((string)$request->input('reason'));
        if ($reason === '') {
            return redirect()->route('cp.rides.show', $id)->with('cp_error', trans('lang.cp_reason_required'));
        }
        $out = Carpool::cancelRide(app(Firestore::class), $ride['id'], $reason, (string)optional(auth()->user())->email);
        $msg = trans('lang.cp_ride_cancelled', ['n' => $out['refunded']]);
        if ($out['failed']) {
            return redirect()->route('cp.rides.show', $id)->with('cp_error', $msg . ' ' . trans('lang.cp_refunds_failed', ['n' => count($out['failed'])]));
        }
        return redirect()->route('cp.rides.show', $id)->with('cp_ok', $msg);
    }

    /* ----------------------------------------------------------------------------------------------- bookings */

    public function bookings(Request $request)
    {
        $db = app(Firestore::class);
        $error = null;
        $rows = [];
        $users = [];
        $rides = [];
        try {
            $sectionId = Carpool::currentSection(Carpool::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query('carpool_bookings', [], [], 10000) as $r) {
                if (Carpool::visible($r['data'], $sectionId, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $users = self::users($db, array_merge(array_column($rows, 'passengerId'), array_column($rows, 'driverId')));
            $paths = [];
            foreach ($rows as $r) {
                if (preg_match(Carpool::ID, (string)($r['rideId'] ?? ''))) {
                    $paths['carpool_rides/' . $r['rideId']] = true;
                }
            }
            foreach (array_chunk(array_keys($paths), 100) as $chunk) {
                foreach ($db->getMany($chunk) as $p => $doc) {
                    if ($doc) {
                        $rides[basename($p)] = $doc['data'] + ['id' => basename($p)];
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        $status = in_array($request->query('status'), Carpool::BOOKING_STATUSES, true) ? $request->query('status') : '';
        $payment = in_array($request->query('payment'), Carpool::PAYMENT_STATUSES, true) ? $request->query('payment') : '';
        $total = count($rows);
        $rows = array_values(array_filter($rows, function ($r) use ($status, $payment) {
            return ($status === '' || ($r['status'] ?? '') === $status) && ($payment === '' || ($r['paymentStatus'] ?? 'unpaid') === $payment);
        }));
        usort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        // paid at a gateway but not recorded (as #114): kept by the website server as carpool_checkouts status paid_not_credited
        $unrecorded = [];
        try {
            foreach ($db->query('carpool_checkouts', [['status', '==', 'paid_not_credited']], [], 200) as $c) {
                $unrecorded[] = $c['data'] + ['id' => $c['id']];
            }
        } catch (\Throwable $e) {
            report($e);
        }
        return view('carpool.bookings', compact('rows', 'users', 'rides', 'status', 'payment', 'total', 'unrecorded', 'error'));
    }

    /** Cancels one booking (a reason is required); a paid seat goes back to the passenger's wallet. */
    public function cancelBooking(Request $request, $id)
    {
        $db = app(Firestore::class);
        $b = preg_match(Carpool::ID, (string)$id) ? $db->get('carpool_bookings/' . $id) : null;
        if (!$b || !Carpool::visible($b['data'], '', Regions::allowedIds())) {
            return back()->with('cp_error', trans('lang.cp_not_found'));
        }
        $reason = trim((string)$request->input('reason'));
        if ($reason === '') {
            return back()->with('cp_error', trans('lang.cp_reason_required'));
        }
        try {
            $amount = Carpool::refundBooking($db, $id, mb_substr($reason, 0, 300), (string)optional(auth()->user())->email);
        } catch (\Throwable $e) {
            report($e);
            return back()->with('cp_error', trans('lang.cp_refunds_failed', ['n' => 1]));
        }
        if ($amount === null) {
            return back()->with('cp_error', trans('lang.cp_booking_closed'));
        }
        return back()->with('cp_ok', $amount > 0
            ? trans('lang.cp_booking_refunded', ['amount' => Carpool::amount($amount, (string)($b['data']['currency'] ?? ''))])
            : trans('lang.cp_booking_cancelled'));
    }

    // ------------------------------------------------------------------------------------------------------------

    private function find($id)
    {
        $doc = preg_match(Carpool::ID, (string)$id) ? app(Firestore::class)->get('carpool_rides/' . $id) : null;
        if (!$doc || !Carpool::visible($doc['data'], '', Regions::allowedIds())) {
            return null;
        }
        return $doc['data'] + ['id' => $doc['id']];
    }

    /** users/{id} for some ids: [id => user]. */
    public static function users(Firestore $db, array $ids)
    {
        $out = [];
        $paths = [];
        foreach (array_unique(array_filter($ids, 'is_string')) as $id) {
            if (preg_match(Carpool::ID, $id)) {
                $paths[] = 'users/' . $id;
            }
        }
        foreach (array_chunk($paths, 100) as $chunk) {
            foreach ($db->getMany($chunk) as $p => $doc) {
                if ($doc) {
                    $out[basename($p)] = $doc['data'] + ['id' => basename($p)];
                }
            }
        }
        return $out;
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
