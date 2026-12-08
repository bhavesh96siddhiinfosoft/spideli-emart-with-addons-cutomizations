<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\Carpool;

/**
 * Spideli Carpool (OF3 a, from Poolmate), admin: the section's dashboard, the customer's carpool card shown on the
 * existing customer page (Poolmate's user page: documents state, travel preferences, cars, rides published and
 * booked, reviews) and the removal of an abusive review. As in Poolmate there are no drivers: every customer may
 * publish and book once approved (users.carpoolDocumentVerify, Document Management type "carpool").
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
            'usersPending' => 0, 'usersApproved' => 0, 'revenue' => [], 'commission' => []];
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
            // Poolmate's pending / approved users
            $c['usersPending'] = count($db->query('users', [['carpoolDocumentVerify', '==', false]], [], 10000));
            $c['usersApproved'] = count($db->query('users', [['carpoolDocumentVerify', '==', true]], [], 10000));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        usort($upcoming, function ($a, $b) { return $a['departureAt']->getTimestamp() <=> $b['departureAt']->getTimestamp(); });
        return view('carpool.dashboard', ['c' => $c, 'upcoming' => array_slice($upcoming, 0, 10), 'section' => $section, 'error' => $error]);
    }

    /**
     * The carpool card of the existing customer page (users/view loads it): empty (204) for a customer who never used
     * carpool, so the page is unchanged for them.
     */
    public function customer($id)
    {
        if (!preg_match(Carpool::ID, (string)$id)) {
            return response('', 204);
        }
        $db = app(Firestore::class);
        try {
            $u = $db->get('users/' . $id);
            if (!$u) {
                return response('', 204);
            }
            $user = $u['data'] + ['id' => $u['id']];
            $allowed = Regions::allowedIds();
            $cars = [];
            foreach ($db->query('carpool_vehicles', [['userId', '==', $id]], [], 100) as $v) {
                $cars[] = $v['data'] + ['id' => $v['id']];
            }
            $rides = [];
            foreach ($db->query('carpool_rides', [['driverId', '==', $id]], [], 1000) as $r) {
                if (Carpool::visible($r['data'], '', $allowed)) {
                    $rides[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $bookings = [];
            foreach ($db->query('carpool_bookings', [['passengerId', '==', $id]], [], 1000) as $b) {
                if (Carpool::visible($b['data'], '', $allowed)) {
                    $bookings[] = $b['data'] + ['id' => $b['id']];
                }
            }
            $reviews = [];
            foreach ($db->query('carpool_reviews', [['toId', '==', $id]], [], 500) as $r) {
                if (empty($r['data']['removed'])) {
                    $reviews[] = $r['data'] + ['id' => $r['id']];
                }
            }
            $prefs = Carpool::preferences($user);
            if (Carpool::verifyState($user) === '' && !$cars && !$rides && !$bookings && !$reviews && !$prefs && trim((string)($user['carpoolBio'] ?? '')) === '') {
                return response('', 204);
            }
            $bookedRides = [];
            $paths = [];
            foreach ($bookings as $b) {
                if (preg_match(Carpool::ID, (string)($b['rideId'] ?? ''))) {
                    $paths['carpool_rides/' . $b['rideId']] = true;
                }
            }
            foreach (array_chunk(array_keys($paths), 100) as $chunk) {
                foreach ($db->getMany($chunk) as $p => $doc) {
                    if ($doc) {
                        $bookedRides[basename($p)] = $doc['data'] + ['id' => basename($p)];
                    }
                }
            }
            $users = CarpoolRideController::users($db, array_merge([$id], array_column($reviews, 'fromId')));
        } catch (\Throwable $e) {
            report($e);
            return response('<div class="alert alert-warning">' . e(trans('lang.cp_read_error')) . '</div>', 200);
        }
        $byDate = function ($k, $desc = true) {
            return function ($a, $b) use ($k, $desc) {
                $x = ($a[$k] ?? null) instanceof \DateTimeInterface ? $a[$k]->getTimestamp() : 0;
                $y = ($b[$k] ?? null) instanceof \DateTimeInterface ? $b[$k]->getTimestamp() : 0;
                return $desc ? $y <=> $x : $x <=> $y;
            };
        };
        usort($rides, $byDate('departureAt'));
        usort($bookings, $byDate('createdAt'));
        usort($reviews, $byDate('createdAt'));
        return view('carpool._customer', [
            'user' => $user, 'prefs' => $prefs, 'cars' => $cars, 'rides' => array_slice($rides, 0, 10), 'ridesTotal' => count($rides),
            'bookings' => $bookings, 'bookedRides' => $bookedRides, 'reviews' => $reviews, 'users' => $users,
        ]);
    }

    /**
     * Removes an abusive review (from the ride page or the customer's carpool card): marked removed (kept for the
     * record, hidden from the app and the pages) and its rating taken out of the person's total, once.
     */
    public function deleteReview($id)
    {
        $db = app(Firestore::class);
        if (!preg_match(Carpool::ID, (string)$id)) {
            return back()->with('cp_error', trans('lang.cp_not_found'));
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
        return back()->with($done ? 'cp_ok' : 'cp_error', trans($done ? 'lang.cp_review_deleted' : 'lang.cp_not_found'));
    }
}
