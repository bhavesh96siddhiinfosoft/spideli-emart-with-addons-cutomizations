<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\RealEstate;
use App\Helpers\Rental;
use App\Helpers\RentalWithdrawal;
use Illuminate\Http\Request;

/**
 * Car Rental Management (client's point 79, answers 28 Dec; R1-R14 in docs/CAR-RENTAL-PLAN.md): the vehicles posted by drivers
 * (driver app) and rental companies (Store panel), approved here one by one with their documents (R3); the bookings (made on
 * spideli.com and in the app; read here, with the admin's cancel before pick-up and the damage decision, R11-R12); the settings
 * per region (commission R10, the owner's answer time R8, free cancellation R12, the damage window R11, the hourly minimum R7);
 * the features the owners tick (R4); the companies' withdrawals. The money is moved by `rental:market` (App\Helpers\Rental).
 */
class RentalMarketController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** [section id, the admin's allowed regions] */
    private function scope($db)
    {
        return [Rental::currentSection(Rental::sections($db)), Regions::allowedIds()];
    }

    private function companies($db)
    {
        $out = [];
        foreach ($db->query(Rental::COMPANIES, [], [], 2000) as $r) {
            $out[$r['id']] = $r['data'] + ['id' => $r['id']];
        }
        return $out;
    }

    /** The drivers who own the listings: [uid => user]. */
    private function drivers($db, array $listings)
    {
        $paths = [];
        foreach ($listings as $l) {
            if (($l['ownerType'] ?? '') === 'driver' && preg_match(Rental::ID, (string)($l['ownerId'] ?? ''))) {
                $paths['users/' . $l['ownerId']] = true;
            }
        }
        $out = [];
        foreach ($paths ? $db->getMany(array_keys($paths)) : [] as $path => $doc) {
            if ($doc) {
                $out[substr($path, 6)] = $doc['data'];
            }
        }
        return $out;
    }

    public static function ownerName(array $l, array $companies, array $drivers)
    {
        if (($l['ownerType'] ?? '') === 'company') {
            return (string)($companies[$l['companyId'] ?? '']['name'] ?? ($l['companyId'] ?? ''));
        }
        $u = $drivers[$l['ownerId'] ?? ''] ?? null;
        return $u ? trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? '')) : (string)($l['ownerId'] ?? '');
    }

    private function vehicleTypes($db)
    {
        $out = [];
        foreach ($db->query('rental_vehicle_type', [], [], 200) as $r) {
            $out[$r['id']] = (string)($r['data']['name'] ?? $r['id']);
        }
        return $out;
    }

    private function features($db)
    {
        $out = [];
        foreach ($db->query(Rental::FEATURES, [], [], 500) as $r) {
            $out[$r['id']] = $r['data'] + ['id' => $r['id']];
        }
        uasort($out, function ($a, $b) { return ((int)($a['order'] ?? 0) <=> (int)($b['order'] ?? 0)) ?: strcasecmp($a['name'] ?? '', $b['name'] ?? ''); });
        return $out;
    }

    private function by()
    {
        return (string)optional(auth()->user())->email;
    }

    /* ------------------------------------------------------------------ listings (R3) */

    public function listings(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $companies = $drivers = $types = [];
        $error = null;
        $f = ['status' => in_array($request->query('status'), Rental::LISTING_STATUSES, true) ? $request->query('status') : '',
            'owner' => in_array($request->query('owner'), Rental::OWNER_TYPES, true) ? $request->query('owner') : '',
            'company' => preg_match(Rental::ID, (string)$request->query('company')) ? (string)$request->query('company') : ''];
        $counts = array_fill_keys(Rental::LISTING_STATUSES, 0);
        try {
            [$sec, $allowed] = $this->scope($db);
            $companies = $this->companies($db);
            $types = $this->vehicleTypes($db);
            foreach ($db->query(Rental::LISTINGS, [], [], 5000) as $r) {
                $l = $r['data'] + ['id' => $r['id']];
                if (!Rental::visible($l, $sec, $allowed)) {
                    continue;
                }
                $counts[Rental::listingState($l)]++;
                if (($f['status'] !== '' && Rental::listingState($l) !== $f['status']) || ($f['owner'] !== '' && ($l['ownerType'] ?? '') !== $f['owner'])
                    || ($f['company'] !== '' && ($l['companyId'] ?? '') !== $f['company'])) {
                    continue;
                }
                $rows[$r['id']] = $l;
            }
            $drivers = $this->drivers($db, $rows);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.rm_read_error');
        }
        uasort($rows, function ($a, $b) {
            return (Rental::listingState($a) === 'pending' ? 0 : 1) <=> (Rental::listingState($b) === 'pending' ? 0 : 1) ?: self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null);
        });
        return view('rental_market.listings.index', compact('rows', 'companies', 'drivers', 'types', 'f', 'counts', 'error'));
    }

    private function findListing($db, $id)
    {
        $doc = preg_match(Rental::ID, (string)$id) ? $db->get(Rental::LISTINGS . '/' . $id) : null;
        return $doc && Rental::visible($doc['data'], '', Regions::allowedIds()) ? $doc['data'] + ['id' => $doc['id']] : null;
    }

    public function listing($id)
    {
        $db = app(Firestore::class);
        $l = $this->findListing($db, $id);
        if (!$l) {
            return redirect()->route('rm.listings')->with('rm_error', trans('lang.rm_not_found'));
        }
        $companies = $this->companies($db);
        $drivers = $this->drivers($db, [$l]);
        $settings = Rental::settings($db, (string)($l['regionId'] ?? ''));
        $problems = Rental::listingProblems($l, $settings, new \DateTimeImmutable());
        $types = $this->vehicleTypes($db);
        $features = $this->features($db);
        $bookings = [];
        foreach ($db->query(Rental::BOOKINGS, [['listingId', '==', $l['id']]], [], 500) as $b) {
            $bookings[$b['id']] = $b['data'] + ['id' => $b['id']];
        }
        uasort($bookings, function ($a, $b) { return self::ts($b['startAt'] ?? null) <=> self::ts($a['startAt'] ?? null); });
        $owner = self::ownerName($l, $companies, $drivers);
        $currency = (string)($l['currency'] ?? '') ?: (string)(new Regions($db))->currencyOf((string)($l['regionId'] ?? ''));
        return view('rental_market.listings.show', compact('l', 'companies', 'owner', 'settings', 'problems', 'types', 'features', 'bookings', 'currency'));
    }

    /** approve (every check passed) | refuse (reason) | hide (reason) | show (back to approved, checks again). */
    public function listingDecide(Request $request, $id)
    {
        $db = app(Firestore::class);
        $l = $this->findListing($db, $id);
        if (!$l) {
            return redirect()->route('rm.listings')->with('rm_error', trans('lang.rm_not_found'));
        }
        $action = (string)$request->input('action');
        $reason = mb_substr(trim((string)$request->input('reason')), 0, 300);
        if (!in_array($action, ['approve', 'refuse', 'hide', 'show'], true)) {
            return redirect()->route('rm.listings.show', $id)->with('rm_error', trans('lang.rm_not_found'));
        }
        if (in_array($action, ['approve', 'show'], true)) {
            $problems = Rental::listingProblems($l, Rental::settings($db, (string)($l['regionId'] ?? '')), new \DateTimeImmutable());
            if ($problems) {
                return redirect()->route('rm.listings.show', $id)->with('rm_errors', array_map(function ($k) { return trans('lang.' . $k); }, $problems));
            }
        }
        if (in_array($action, ['refuse', 'hide'], true) && $reason === '') {
            return redirect()->route('rm.listings.show', $id)->with('rm_error', trans('lang.rm_reason_required'));
        }
        $status = ['approve' => 'approved', 'show' => 'approved', 'refuse' => 'refused', 'hide' => 'hidden'][$action];
        $upd = ['status' => $status, 'review' => ['reason' => in_array($status, ['refused', 'hidden'], true) ? $reason : '', 'at' => Value::serverTimestamp(), 'by' => $this->by()],
            'updatedAt' => Value::serverTimestamp()];
        if ($status === 'hidden') {
            $upd += ['hiddenReason' => 'admin', 'hiddenBy' => $this->by(), 'hiddenAt' => Value::serverTimestamp()];
        } else {
            $upd += ['hiddenReason' => null];
        }
        $db->batch([$db->write('update', Rental::LISTINGS . '/' . $id, $upd)]);
        $type = ['approved' => 'rm_listing_approved', 'refused' => 'rm_listing_refused', 'hidden' => 'rm_listing_hidden'][$status];
        Rental::notifyOwner($db, $l, $type, ['vehicle' => Rental::vehicleName($l), 'reason' => $reason], $id);
        return redirect()->route('rm.listings.show', $id)->with('rm_ok', trans('lang.rm_listing_' . $status . '_ok'));
    }

    /* ------------------------------------------------------------------ bookings (R7-R14) */

    public function bookings(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $companies = $listings = [];
        $error = null;
        $f = ['status' => in_array($request->query('status'), Rental::BOOKING_STATUSES, true) ? $request->query('status') : '',
            'owner' => in_array($request->query('owner'), Rental::OWNER_TYPES, true) ? $request->query('owner') : ''];
        [$from, $to] = CommoditiesController::dayRange((string)$request->query('from', ''), (string)$request->query('to', ''));
        $f += ['from' => $from ? $from->format('Y-m-d') : '', 'to' => $to ? $to->format('Y-m-d') : ''];
        try {
            [$sec, $allowed] = $this->scope($db);
            $companies = $this->companies($db);
            foreach ($db->query(Rental::BOOKINGS, [], [], 20000) as $r) {
                $b = $r['data'];
                if (!Rental::visible($b, $sec, $allowed) || ($f['status'] !== '' && Rental::bookingState($b) !== $f['status']) || ($f['owner'] !== '' && ($b['ownerType'] ?? '') !== $f['owner'])
                    || ($from && (!(($b['startAt'] ?? null) instanceof \DateTimeInterface) || $b['startAt'] < $from || $b['startAt'] > $to))) {
                    continue;
                }
                $rows[$r['id']] = $b + ['id' => $r['id']];
            }
            $paths = [];
            foreach ($rows as $b) {
                if (preg_match(Rental::ID, (string)($b['listingId'] ?? ''))) {
                    $paths[Rental::LISTINGS . '/' . $b['listingId']] = true;
                }
            }
            foreach ($paths ? $db->getMany(array_keys($paths)) : [] as $path => $doc) {
                if ($doc) {
                    $listings[substr($path, strlen(Rental::LISTINGS) + 1)] = $doc['data'];
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.rm_read_error');
        }
        uasort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        $drivers = $this->drivers($db, $listings);
        return view('rental_market.bookings.index', compact('rows', 'companies', 'listings', 'drivers', 'f', 'error'));
    }

    private function findBooking($db, $id)
    {
        $doc = preg_match(Rental::ID, (string)$id) ? $db->get(Rental::BOOKINGS . '/' . $id) : null;
        return $doc && Rental::visible($doc['data'], '', Regions::allowedIds()) ? $doc['data'] + ['id' => $doc['id']] : null;
    }

    public function booking($id)
    {
        $db = app(Firestore::class);
        $b = $this->findBooking($db, $id);
        if (!$b) {
            return redirect()->route('rm.bookings')->with('rm_error', trans('lang.rm_not_found'));
        }
        $l = preg_match(Rental::ID, (string)($b['listingId'] ?? '')) ? ($db->get(Rental::LISTINGS . '/' . $b['listingId'])['data'] ?? null) : null;
        $companies = $this->companies($db);
        $owner = $l ? self::ownerName($l, $companies, $this->drivers($db, [$l])) : '';
        $customer = preg_match(Rental::ID, (string)($b['customerId'] ?? '')) ? ($db->get('users/' . $b['customerId'])['data'] ?? null) : null;
        $settings = Rental::settings($db, (string)($b['regionId'] ?? ''));
        $plan = Rental::decide($b, $settings, new \DateTimeImmutable());
        return view('rental_market.bookings.show', compact('b', 'l', 'owner', 'customer', 'settings', 'plan'));
    }

    /** R12: the admin cancels before pick-up; the customer is refunded in full at once. */
    public function bookingCancel(Request $request, $id)
    {
        $db = app(Firestore::class);
        if (!$this->findBooking($db, $id)) {
            return redirect()->route('rm.bookings')->with('rm_error', trans('lang.rm_not_found'));
        }
        $reason = trim((string)$request->input('reason'));
        if ($reason === '') {
            return redirect()->route('rm.bookings.show', $id)->with('rm_error', trans('lang.rm_reason_required'));
        }
        try {
            $err = Rental::adminCancel($db, $id, $reason, $this->by(), new \DateTimeImmutable());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('rm.bookings.show', $id)->with('rm_error', trans('lang.rm_save_failed'));
        }
        return redirect()->route('rm.bookings.show', $id)->with($err === '' ? 'rm_ok' : 'rm_error', trans('lang.' . ($err === '' ? 'rm_booking_cancelled_ok' : $err)));
    }

    /** R11: the admin decides a damage claim (an amount of the deposit for the owner, the rest back to the customer). */
    public function bookingDamage(Request $request, $id)
    {
        $data = $request->validate(['toOwner' => 'required|numeric|min:0|max:1000000000', 'note' => 'required|string|max:500']);
        $db = app(Firestore::class);
        if (!$this->findBooking($db, $id)) {
            return redirect()->route('rm.bookings')->with('rm_error', trans('lang.rm_not_found'));
        }
        try {
            $err = Rental::decideDamage($db, $id, $data['toOwner'], $data['note'], $this->by(), new \DateTimeImmutable());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('rm.bookings.show', $id)->with('rm_error', trans('lang.rm_save_failed'));
        }
        return redirect()->route('rm.bookings.show', $id)->with($err === '' ? 'rm_ok' : 'rm_error', trans('lang.' . ($err === '' ? 'rm_damage_decided_ok' : $err)));
    }

    /* ------------------------------------------------------------------ settings per region */

    public function settings(Request $request)
    {
        $db = app(Firestore::class);
        $regions = (new Regions($db))->visible(false);
        $regionId = isset($regions[(string)$request->query('region')]) ? (string)$request->query('region') : (string)(array_key_first($regions) ?? '');
        $s = $regionId !== '' ? Rental::settings($db, $regionId) : Rental::clean([]);
        return view('rental_market.settings', compact('regions', 'regionId', 's'));
    }

    public function settingsSave(Request $request)
    {
        $data = $request->validate([
            'regionId' => ['required', 'string', 'regex:' . Rental::ID],
            'commissionPercent' => 'required|numeric|min:0|max:100',
            'acceptMinutes' => 'required|integer|min:5|max:2880',
            'freeCancelHours' => 'required|integer|min:0|max:720',
            'damageHours' => 'required|integer|min:1|max:168',
            'hourMin' => 'required|integer|min:1|max:24',
            'minWithdrawal' => 'nullable|numeric|min:0|max:100000000',
        ]);
        $db = app(Firestore::class);
        if (!isset((new Regions($db))->visible(false)[$data['regionId']])) {
            return redirect()->route('rm.settings')->with('rm_error', trans('lang.rm_region_not_allowed'));
        }
        $db->batch([$db->write('set', Rental::SETTINGS . '/' . $data['regionId'], [
            'regionId' => $data['regionId'],
            'commissionPercent' => RealEstate::num($data['commissionPercent']),
            'acceptMinutes' => (int)$data['acceptMinutes'],
            'freeCancelHours' => (int)$data['freeCancelHours'],
            'damageHours' => (int)$data['damageHours'],
            'hourMin' => (int)$data['hourMin'],
            'inspectionRequired' => $request->boolean('inspectionRequired'),
            'minWithdrawal' => is_numeric($data['minWithdrawal'] ?? null) && (float)$data['minWithdrawal'] > 0 ? RealEstate::num($data['minWithdrawal']) : null,
            'updatedAt' => Value::serverTimestamp(),
            'updatedBy' => $this->by(),
        ])]);
        return redirect()->route('rm.settings', ['region' => $data['regionId']])->with('rm_ok', trans('lang.rm_settings_saved'));
    }

    /* ------------------------------------------------------------------ features (R4) */

    public function featuresList()
    {
        $db = app(Firestore::class);
        $rows = $used = [];
        $error = null;
        try {
            $rows = $this->features($db);
            foreach ($db->query(Rental::LISTINGS, [], [], 5000) as $r) {
                foreach ((array)($r['data']['features'] ?? []) as $fid) {
                    $used[(string)$fid] = ($used[(string)$fid] ?? 0) + 1;
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.rm_read_error');
        }
        return view('rental_market.features', compact('rows', 'used', 'error'));
    }

    public function featureSave(Request $request)
    {
        $data = $request->validate(['id' => ['nullable', 'string', 'regex:' . Rental::ID], 'name' => 'required|string|max:60', 'order' => 'nullable|integer|min:0|max:999']);
        $db = app(Firestore::class);
        $id = (string)($data['id'] ?? '');
        if ($id !== '' && !$db->get(Rental::FEATURES . '/' . $id)) {
            return redirect()->route('rm.features')->with('rm_error', trans('lang.rm_not_found'));
        }
        $name = trim($data['name']);
        foreach ($this->features($db) as $fid => $f) {
            if ($fid !== $id && mb_strtolower(trim($f['name'] ?? '')) === mb_strtolower($name)) {
                return redirect()->route('rm.features')->with('rm_error', trans('lang.rm_feature_exists'));
            }
        }
        $doc = ['name' => $name, 'order' => (int)($data['order'] ?? 0), 'updatedAt' => Value::serverTimestamp()];
        if ($id === '') {
            $id = RealEstate::newId();
            $doc += ['id' => $id, 'active' => true, 'createdAt' => Value::serverTimestamp()];
            $db->batch([$db->write('set', Rental::FEATURES . '/' . $id, $doc)]);
        } else {
            $db->batch([$db->write('update', Rental::FEATURES . '/' . $id, $doc)]);
        }
        return redirect()->route('rm.features')->with('rm_ok', trans('lang.rm_feature_saved'));
    }

    /** The Active switch: POST value (1|0). JSON. */
    public function featureToggle(Request $request, $id)
    {
        $db = app(Firestore::class);
        if (!preg_match(Rental::ID, (string)$id) || !$db->get(Rental::FEATURES . '/' . $id)) {
            return response()->json(['ok' => false, 'message' => trans('lang.rm_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db->batch([$db->write('update', Rental::FEATURES . '/' . $id, ['active' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on, 'message' => trans('lang.rm_feature_saved')]);
    }

    /** Only a feature no listing uses (else switch it off). */
    public function featureDelete($id)
    {
        $db = app(Firestore::class);
        if (!preg_match(Rental::ID, (string)$id) || !$db->get(Rental::FEATURES . '/' . $id)) {
            return redirect()->route('rm.features')->with('rm_error', trans('lang.rm_not_found'));
        }
        foreach ($db->query(Rental::LISTINGS, [['features', 'array-contains', $id]], [], 1) as $r) {
            return redirect()->route('rm.features')->with('rm_error', trans('lang.rm_feature_in_use'));
        }
        $db->batch([$db->write('delete', Rental::FEATURES . '/' . $id, [])]);
        return redirect()->route('rm.features')->with('rm_ok', trans('lang.rm_feature_deleted'));
    }

    /* ------------------------------------------------------------------ withdrawals (the companies) */

    public function withdrawals(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $companies = [];
        $error = null;
        try {
            [$sec, $allowed] = $this->scope($db);
            $companies = $this->companies($db);
            foreach ($db->query(Rental::WITHDRAWALS, [], [], 2000) as $r) {
                if (Rental::visible($r['data'], $sec, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.rm_read_error');
        }
        $status = in_array($request->query('status'), RentalWithdrawal::STATUSES, true) ? $request->query('status') : '';
        $pending = count(array_filter($rows, function ($d) { return ($d['status'] ?? '') === 'pending'; }));
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($d) use ($status) { return ($d['status'] ?? '') === $status; }));
        }
        usort($rows, function ($a, $b) {
            return (($a['status'] ?? '') === 'pending' ? 0 : 1) <=> (($b['status'] ?? '') === 'pending' ? 0 : 1) ?: self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null);
        });
        return view('rental_market.withdrawals', compact('rows', 'companies', 'status', 'pending', 'error'));
    }

    public function withdrawalAccept(Request $request, $id)
    {
        return $this->decideWithdrawal($request, $id, 'accept');
    }

    public function withdrawalReject(Request $request, $id)
    {
        return $this->decideWithdrawal($request, $id, 'reject');
    }

    private function decideWithdrawal(Request $request, $id, $action)
    {
        if (!preg_match('/^rmw_[0-9]+_[a-z0-9]{10}$/', (string)$id)) {
            return redirect()->route('rm.withdrawals')->with('rm_error', trans('lang.rm_not_found'));
        }
        $db = app(Firestore::class);
        try {
            $err = $action === 'accept' ? RentalWithdrawal::accept($db, $id, $request->input('reference'), $request->input('note'), $this->by())
                : RentalWithdrawal::reject($db, $id, $request->input('note'), $this->by());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('rm.withdrawals')->with('rm_error', trans('lang.rm_save_failed'));
        }
        if ($err !== '') {
            return redirect()->route('rm.withdrawals')->with('rm_error', $err);
        }
        return redirect()->route('rm.withdrawals')->with('rm_ok', trans('lang.rm_wd_' . ($action === 'accept' ? 'accepted' : 'rejected')));
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
