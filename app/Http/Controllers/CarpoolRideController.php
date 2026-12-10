<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\Carpool;
use Illuminate\Http\Request;

/**
 * Spideli Carpool, admin: Poolmate's "Rides" menu = the rides (carpool_rides, published by customers in the app),
 * each with its passengers (carpool_bookings, paid at booking by the website server) and its reviews. The admin
 * follows them and may cancel a ride or one booking: paid seats are refunded to the passenger's main wallet
 * (Carpool::cancelRide / refundBooking).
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
        $status = in_array($request->query('status'), array_merge(Carpool::RIDE_STATUSES, ['not_finished']), true) ? $request->query('status') : '';
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $notFinished = count(array_filter($rows, function ($r) use ($now) { return Carpool::notFinished($r, $now); }));   // D11
        $driver = preg_match(Carpool::ID, (string)$request->query('driver')) ? (string)$request->query('driver') : '';
        $counts = array_fill_keys(Carpool::RIDE_STATUSES, 0);
        foreach ($rows as $r) {
            $s = $r['status'] ?? 'published';
            $counts[$s] = ($counts[$s] ?? 0) + 1;
        }
        $total = count($rows);
        $rows = array_values(array_filter($rows, function ($r) use ($status, $driver, $now) {
            $ok = $status === 'not_finished' ? Carpool::notFinished($r, $now) : ($status === '' || ($r['status'] ?? 'published') === $status);
            return $ok && ($driver === '' || ($r['driverId'] ?? '') === $driver);
        }));
        usort($rows, function ($a, $b) { return self::ts($b['departureAt'] ?? null) <=> self::ts($a['departureAt'] ?? null); });
        // paid at a gateway but not recorded (as #114): kept by the website server as carpool_checkouts status paid_not_credited
        $unrecorded = [];
        try {
            foreach ($db->query('carpool_checkouts', [['status', '==', 'paid_not_credited']], [], 200) as $c) {
                $unrecorded[] = $c['data'] + ['id' => $c['id']];
            }
        } catch (\Throwable $e) {
            report($e);
        }
        return view('carpool.rides.index', compact('rows', 'users', 'status', 'driver', 'counts', 'total', 'unrecorded', 'error', 'notFinished'));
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
        $reviews = [];
        try {
            foreach ($db->query('carpool_bookings', [['rideId', '==', $ride['id']]], [], 500) as $b) {
                $bookings[] = $b['data'] + ['id' => $b['id']];
            }
            foreach ($db->query('carpool_reviews', [['rideId', '==', $ride['id']]], [], 500) as $r) {
                if (empty($r['data']['removed'])) {
                    $reviews[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $users = self::users($db, array_merge([$ride['driverId'] ?? ''], array_column($bookings, 'passengerId'),
                array_column($reviews, 'fromId'), array_column($reviews, 'toId')));
            if (preg_match(Carpool::ID, (string)($ride['vehicleId'] ?? ''))) {
                $v = $db->get('carpool_vehicles/' . $ride['vehicleId']);
                $vehicle = $v ? $v['data'] + ['id' => $v['id']] : null;
            }
        } catch (\Throwable $e) {
            report($e);
        }
        usort($bookings, function ($a, $b) { return self::ts($a['createdAt'] ?? null) <=> self::ts($b['createdAt'] ?? null); });
        // OF3 b second pass (D22): the item types the ride offers, with their unit and title
        $parcelOffers = $catTitles = [];
        try {
            if (!empty($ride['parcelOffers'])) {   // the item types of Carpool > Parcel item types (user, 10 Dec)
                $types = Carpool::itemTypes($db);
                $parcelOffers = Carpool::parcelOffers($ride, Carpool::withItemTypes(Carpool::settings($db, (string)($ride['sectionId'] ?? ''))['parcel'],
                    array_map(function ($t) { return ['publish' => true] + $t; }, $types)));
                $catTitles = array_map(function ($t) { return $t['title']; }, $types);
            }
        } catch (\Throwable $e) {
            report($e);
        }
        return view('carpool.rides.show', compact('ride', 'bookings', 'users', 'vehicle', 'reviews', 'parcelOffers', 'catTitles'));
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

    /**
     * D11 (user, 9 Dec): the driver never pressed Finish; the admin marks the departed ride as completed. The money job
     * (carpool:money, every 10 minutes) then pays the driver for the accepted seats and refunds the unanswered requests.
     */
    public function complete($id)
    {
        $ride = $this->find($id);
        if (!$ride) {
            return redirect()->route('cp.rides')->with('cp_error', trans('lang.cp_not_found'));
        }
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if (!Carpool::completeRide(app(Firestore::class), $ride['id'], (string)optional(auth()->user())->email, $now)) {
            return redirect()->route('cp.rides.show', $id)->with('cp_error', trans('lang.cp_complete_refused'));
        }
        return redirect()->route('cp.rides.show', $id)->with('cp_ok', trans('lang.cp_ride_completed_admin'));
    }

    /** OF3 b (D14): the admin confirms a parcel was delivered (code lost or locked); the money job pays the traveller. */
    public function deliver($id)
    {
        $db = app(Firestore::class);
        $b = preg_match(Carpool::ID, (string)$id) ? $db->get('carpool_bookings/' . $id) : null;
        if (!$b) {
            return redirect()->route('cp.rides')->with('cp_error', trans('lang.cp_not_found'));
        }
        $ok = Carpool::markDelivered($db, $id, (string)optional(auth()->user())->email);
        $back = !empty($b['data']['rideId']) ? redirect()->route('cp.rides.show', $b['data']['rideId']) : back();
        return $back->with($ok ? 'cp_ok' : 'cp_error', trans($ok ? 'lang.cp_parcel_marked_delivered' : 'lang.cp_parcel_deliver_refused'));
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
