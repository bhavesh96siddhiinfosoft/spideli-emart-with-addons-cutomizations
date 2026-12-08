<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\Carpool;
use Illuminate\Http\Request;

/**
 * Spideli Carpool (OF3 a, from Poolmate), admin: the section's dashboard, the settings per region
 * (carpool_settings/{regionId}), the carpool drivers (customers with carpoolDriver: true, their documents reviewed in
 * Document Management type "carpool") and the reviews (carpool_reviews).
 */
class CarpoolController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** The dashboard of a Carpool section (HomeController sends carpool-service here). */
    public function dashboard($sectionId = null)
    {
        $db = app(Firestore::class);
        $error = null;
        $section = null;
        $c = ['rides' => array_fill_keys(Carpool::RIDE_STATUSES, 0), 'ridesTotal' => 0, 'bookings' => 0, 'seats' => 0,
            'driversPending' => 0, 'drivers' => 0, 'carsPending' => 0, 'revenue' => [], 'commission' => []];
        $upcoming = [];
        try {
            $sections = Carpool::sections($db);
            $sectionId = isset($sections[$sectionId]) ? $sectionId : Carpool::currentSection($sections);
            $section = $sectionId !== '' ? $db->get('sections/' . $sectionId) : null;
            $allowed = Regions::allowedIds();
            $now = time();
            foreach ($db->query('carpool_rides', [], [], 5000) as $r) {
                $d = $r['data'];
                if (!Carpool::visible($d, $sectionId, $allowed)) {
                    continue;
                }
                $c['ridesTotal']++;
                $st = (string)($d['status'] ?? 'published');
                $c['rides'][$st] = ($c['rides'][$st] ?? 0) + 1;
                $dep = $d['departureAt'] ?? null;
                if ($st === 'published' && $dep instanceof \DateTimeInterface && $dep->getTimestamp() >= $now) {
                    $upcoming[] = $d + ['id' => $r['id']];
                }
            }
            foreach ($db->query('carpool_bookings', [], [], 10000) as $r) {
                $d = $r['data'];
                if (!Carpool::visible($d, $sectionId, $allowed)) {
                    continue;
                }
                $c['bookings']++;
                if (in_array($d['paymentStatus'] ?? '', ['paid', 'settled'], true)) {
                    $c['seats'] += (int)($d['seats'] ?? 0);
                    $cur = (string)($d['currency'] ?? '');
                    $c['revenue'][$cur] = ($c['revenue'][$cur] ?? 0) + (float)($d['total'] ?? 0);
                    if (($d['paymentStatus'] ?? '') === 'settled') {
                        $c['commission'][$cur] = ($c['commission'][$cur] ?? 0) + (float)($d['commission'] ?? 0);
                    }
                }
            }
            foreach ($db->query('users', [['carpoolDriver', '==', true]]) as $u) {
                $c['drivers']++;
                if (($u['data']['carpoolDocumentVerify'] ?? false) !== true) {
                    $c['driversPending']++;
                }
            }
            foreach ($db->query('carpool_vehicles', [['status', '==', 'pending']]) as $v) {
                if (Carpool::visible($v['data'], '', $allowed)) {
                    $c['carsPending']++;
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        usort($upcoming, function ($a, $b) { return $a['departureAt']->getTimestamp() <=> $b['departureAt']->getTimestamp(); });
        return view('carpool.dashboard', ['c' => $c, 'upcoming' => array_slice($upcoming, 0, 10), 'section' => $section, 'error' => $error]);
    }

    /* ----------------------------------------------------------------------------------------------- settings */

    public function settings(Request $request)
    {
        $db = app(Firestore::class);
        $regions = [];
        $error = null;
        try {
            $regions = (new Regions($db))->visible(false);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        $regionId = (string)$request->query('region', '');
        if (!isset($regions[$regionId])) {
            $regionId = (string)(array_key_first($regions) ?? '');
        }
        $s = $regionId !== '' ? Carpool::settings($db, $regionId) : Carpool::defaultSettings() + ['saved' => false];
        return view('carpool.settings', ['regions' => $regions, 'regionId' => $regionId, 's' => $s, 'error' => $error]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'regionId' => ['required', 'string', 'regex:' . Carpool::ID],
            'searchRadiusKm' => 'required|numeric|min:1|max:200',
            'priceVariationPercent' => 'required|integer|min:0|max:100',
            'hoursBetweenRides' => 'required|numeric|min:0|max:72',
            'maxSeats' => 'required|integer|min:1|max:8',
            'freeCancellationHours' => 'required|integer|min:0|max:168',
        ]);
        $db = app(Firestore::class);
        if (!isset((new Regions($db))->visible(false)[$data['regionId']])) {
            return redirect()->route('cp.settings')->with('cp_error', trans('lang.cp_region_not_allowed'));
        }
        $db->batch([$db->write('set', 'carpool_settings/' . $data['regionId'], [
            'regionId' => $data['regionId'],
            'searchRadiusKm' => (float)$data['searchRadiusKm'] + 0,
            'priceVariationPercent' => (int)$data['priceVariationPercent'],
            'hoursBetweenRides' => (float)$data['hoursBetweenRides'] + 0,
            'maxSeats' => (int)$data['maxSeats'],
            'freeCancellationHours' => (int)$data['freeCancellationHours'],
            'womenOnlyAllowed' => $request->boolean('womenOnlyAllowed'),
            'bookingNeedsVerification' => $request->boolean('bookingNeedsVerification'),
            'autoAccept' => $request->boolean('autoAccept'),
            'updatedAt' => Value::serverTimestamp(),
            'updatedBy' => (string)optional(auth()->user())->email,
        ])]);
        return redirect()->route('cp.settings', ['region' => $data['regionId']])->with('cp_ok', trans('lang.cp_settings_saved'));
    }

    /* ----------------------------------------------------------------------------------------------- drivers */

    /** The carpool drivers: customers who publish rides, their documents (Document Management "carpool"), cars, rides. */
    public function drivers(Request $request)
    {
        $db = app(Firestore::class);
        $error = null;
        $rows = [];
        $cars = [];
        $rides = [];
        try {
            foreach ($db->query('users', [['carpoolDriver', '==', true]], [], 5000) as $u) {
                $rows[] = $u['data'] + ['id' => $u['id']];
            }
            foreach ($db->query('carpool_vehicles', [], [], 5000) as $v) {
                $o = (string)($v['data']['userId'] ?? '');
                $cars[$o][$v['data']['status'] ?? 'pending'] = ($cars[$o][$v['data']['status'] ?? 'pending'] ?? 0) + 1;
            }
            foreach ($db->query('carpool_rides', [], [], 5000) as $r) {
                $o = (string)($r['data']['driverId'] ?? '');
                $rides[$o] = ($rides[$o] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        $f = in_array($request->query('status'), ['approved', 'pending'], true) ? $request->query('status') : '';
        $counts = ['all' => count($rows), 'approved' => 0, 'pending' => 0];
        foreach ($rows as $r) {
            $counts[($r['carpoolDocumentVerify'] ?? false) === true ? 'approved' : 'pending']++;
        }
        if ($f !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($f) {
                return (($r['carpoolDocumentVerify'] ?? false) === true) === ($f === 'approved');
            }));
        }
        usort($rows, function ($a, $b) { return strcasecmp(Carpool::personName($a), Carpool::personName($b)); });
        return view('carpool.drivers', compact('rows', 'cars', 'rides', 'f', 'counts', 'error'));
    }

    /** Lets a driver publish rides or not (carpoolActive), whatever their documents. JSON. */
    public function toggleDriver(Request $request, $id)
    {
        $db = app(Firestore::class);
        $u = preg_match(Carpool::ID, (string)$id) ? $db->get('users/' . $id) : null;
        if (!$u || ($u['data']['carpoolDriver'] ?? false) !== true) {
            return response()->json(['ok' => false, 'message' => trans('lang.cp_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db->batch([$db->write('update', 'users/' . $id, ['carpoolActive' => $on])]);
        return response()->json(['ok' => true, 'value' => $on,
            'message' => trans('lang.cp_switch_' . ($on ? 'on' : 'off'), ['name' => Carpool::personName($u['data'])])]);
    }

    /* ----------------------------------------------------------------------------------------------- reviews */

    public function reviews(Request $request)
    {
        $db = app(Firestore::class);
        $error = null;
        $rows = [];
        $users = [];
        try {
            $allowed = Regions::allowedIds();
            foreach ($db->query('carpool_reviews', [], [], 5000) as $r) {
                if (empty($r['data']['removed']) && Carpool::visible($r['data'], '', $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $paths = [];
            foreach ($rows as $r) {
                foreach (['fromId', 'toId'] as $k) {
                    if (preg_match(Carpool::ID, (string)($r[$k] ?? ''))) {
                        $paths['users/' . $r[$k]] = true;
                    }
                }
            }
            foreach (array_chunk(array_keys($paths), 100) as $chunk) {
                foreach ($db->getMany($chunk) as $p => $doc) {
                    if ($doc) {
                        $users[basename($p)] = $doc['data'] + ['id' => basename($p)];
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        usort($rows, function ($a, $b) {
            return (($b['createdAt'] ?? null) instanceof \DateTimeInterface ? $b['createdAt']->getTimestamp() : 0)
                <=> (($a['createdAt'] ?? null) instanceof \DateTimeInterface ? $a['createdAt']->getTimestamp() : 0);
        });
        return view('carpool.reviews', compact('rows', 'users', 'error'));
    }

    /**
     * Removes an abusive review: marked removed (kept for the record, hidden from the app and the lists) and its
     * rating taken out of the person's total, once.
     */
    public function deleteReview($id)
    {
        $db = app(Firestore::class);
        if (!preg_match(Carpool::ID, (string)$id)) {
            return redirect()->route('cp.reviews')->with('cp_error', trans('lang.cp_not_found'));
        }
        $done = $db->transaction(function ($t) use ($id) {
            $r = $t->get('carpool_reviews/' . $id);
            if (!$r || !empty($r['data']['removed'])) {
                return false;
            }
            $to = (string)($r['data']['toId'] ?? '');
            $rating = is_numeric($r['data']['rating'] ?? null) ? (float)$r['data']['rating'] : 0;
            if (preg_match(Carpool::ID, $to) && ($u = $t->get('users/' . $to))) {
                $sum = (float)($u['data']['carpoolReviewSum'] ?? 0);
                $count = (int)($u['data']['carpoolReviewCount'] ?? 0);
                $t->update('users/' . $to, ['carpoolReviewSum' => max(0, round($sum - $rating, 2)), 'carpoolReviewCount' => max(0, $count - 1)]);
            }
            $t->update('carpool_reviews/' . $id, ['removed' => true, 'removedAt' => Value::serverTimestamp(),
                'removedBy' => (string)optional(auth()->user())->email]);
            return true;
        });
        return redirect()->route('cp.reviews')->with($done ? 'cp_ok' : 'cp_error', trans($done ? 'lang.cp_review_deleted' : 'lang.cp_not_found'));
    }
}
