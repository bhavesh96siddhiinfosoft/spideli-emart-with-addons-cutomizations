<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Value;

/**
 * Spideli Carpool (second client document, OF3 a; plan docs/CARPOOL-POOLMATE-INTEGRATION-PLAN.txt), built from the
 * Poolmate product inside Spideli (decisions 8 Dec): any customer may drive once the admin approved their documents and
 * their car; a seat is paid at booking (wallet or the region's gateways, by the server), held, credited to the driver
 * minus the commission when the ride is completed, refunded to the wallet when cancelled.
 *
 * As in Poolmate (user, 8 Dec) there are no "drivers": every customer may publish rides and book seats. Poolmate's
 * approved / pending users = users.carpoolDocumentVerify true / false (Document Management type "carpool"; the app
 * writes false when the customer sends their carpool documents; kept apart from isDocumentVerify, the badge).
 *
 * Collections (the app and the website server write rides and bookings; the admin follows and cancels):
 *   sections/{id}.carpoolSettings Poolmate's ride settings, on the Carpool section (defaults below)
 *   carpool_vehicles/{id}         a customer's car (Car Make / Car Model / Vehicle Type of the Carpool section)
 *   carpool_rides/{id}            a published ride (Poolmate's `booking`)
 *   carpool_bookings/{id}         a passenger's seats on a ride (Poolmate's `bookedUser`), top-level for the lists
 *   carpool_reviews/{id}          ratings after a ride
 * users/{uid}: carpoolDocumentVerify, carpoolPreferences {chattiness, music, pets, smoking} (Poolmate's travel
 * preferences, as codes), carpoolBio, carpoolReviewSum / carpoolReviewCount.
 */
class Carpool
{
    const FLAG = 'carpool-service';
    const SERVICE_NAME = 'Carpool Service';
    const ID = '/^[A-Za-z0-9_-]{1,128}$/';
    const RIDE_STATUSES = ['published', 'ongoing', 'completed', 'cancelled'];
    const BOOKING_STATUSES = ['requested', 'accepted', 'refused', 'cancelled', 'completed'];
    const PAYMENT_STATUSES = ['unpaid', 'paid', 'refunded', 'settled'];
    /** Poolmate's travel preferences (its sentences, stored here as codes; texts lang.cp_pref_{topic}_{code}). */
    const PREFERENCES = [
        'chattiness' => ['love', 'comfortable', 'quiet'],
        'music' => ['playlist', 'mood', 'silence'],
        'pets' => ['welcome', 'conditional', 'no'],
        'smoking' => ['fine', 'breaks_ok', 'no'],
    ];
    const REFUND_NOTE = 'Carpool seat refunded';
    const EARNING_NOTE = 'Carpool ride earning';
    /** D11 (user, 9 Dec): a ride still published / ongoing this long after departure waits for the admin (cancel or complete). */
    const NOT_FINISHED_HOURS = 24;
    const REFUND_REASONS = ['refused', 'no_answer', 'driver_cancelled', 'ride_cancelled', 'passenger_cancelled', 'cancelled'];
    const ZERO_DECIMAL = ['XAF', 'XOF', 'GNF', 'RWF'];

    /** Poolmate's ride settings (Settings > Global > Ride settings / Ride distance), kept on the Carpool section. */
    public static function defaultSettings()
    {
        return [
            'searchRadiusKm' => 10,
            'priceVariationPercent' => 30,
            'hoursBetweenRides' => 2,
            'publishNeedsVerification' => true,
            'bookingNeedsVerification' => false,
            'freeCancelHours' => 24,   // D9 (user, 9 Dec): a passenger's cancel is refunded only this many hours before departure
        ];
    }

    /** A Carpool section's settings (sections/{id}.carpoolSettings), the defaults for what is not saved. */
    public static function settings($db, $sectionId)
    {
        $s = [];
        if (is_string($sectionId) && preg_match(self::ID, $sectionId)) {
            $doc = $db->get('sections/' . $sectionId);
            $s = is_array($doc['data']['carpoolSettings'] ?? null) ? $doc['data']['carpoolSettings'] : [];
        }
        $d = self::defaultSettings();
        $out = ['saved' => !empty($s)];
        foreach ($d as $k => $v) {
            $out[$k] = is_bool($v) ? (array_key_exists($k, $s) ? $s[$k] === true : $v) : (is_numeric($s[$k] ?? null) ? $s[$k] + 0 : $v);
        }
        return $out;
    }

    /** The section ids whose service is the Carpool Service. [id => name] */
    public static function sections($db)
    {
        $out = [];
        foreach ($db->query('sections', [['serviceTypeFlag', '==', self::FLAG]]) as $r) {
            $out[$r['id']] = (string)($r['data']['name'] ?? $r['id']);
        }
        asort($out);
        return $out;
    }

    /** The Carpool section chosen in the header, when it is one ('' otherwise). */
    public static function currentSection(array $sections)
    {
        $id = (string)($_COOKIE['section_id'] ?? '');
        return ($_COOKIE['service_type'] ?? '') === self::FLAG && isset($sections[$id]) ? $id : '';
    }

    /** The chosen section (when one) and the admin's regions (an admin tied to regions sees only theirs). */
    public static function visible(array $doc, $sectionId, array $allowedRegions)
    {
        if ($sectionId !== '' && ($doc['sectionId'] ?? '') !== '' && $doc['sectionId'] !== $sectionId) {
            return false;
        }
        return !$allowedRegions || in_array($doc['regionId'] ?? '', $allowedRegions, true);
    }

    /** "First Last" of a users document. */
    public static function personName(array $u = null)
    {
        if (!$u) {
            return '';
        }
        $n = trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? ''));
        return $n !== '' ? $n : (string)($u['email'] ?? ($u['id'] ?? ''));
    }

    /** The place's name of a {name, address, latitude, longitude} map (or a plain string). */
    public static function place($p)
    {
        if (is_array($p)) {
            return trim((string)($p['name'] ?? ($p['address'] ?? '')));
        }
        return (string)$p;
    }

    public static function display($at, $tz = null)
    {
        if (!$at instanceof \DateTimeInterface) {
            return '';
        }
        return \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone($tz ?: config('app.timezone')))->format('d M Y, H:i');
    }

    public static function amount($v, $currency = '')
    {
        if (!is_numeric($v)) {
            return '';
        }
        $v = (float)$v;
        $s = floor($v) == $v ? number_format($v, 0, '.', ',') : number_format($v, 2, '.', ',');
        return trim($s . ' ' . $currency);
    }

    public static function badge($status)
    {
        return [
            'published' => 'badge-primary', 'ongoing' => 'badge-info', 'completed' => 'badge-success', 'cancelled' => 'badge-secondary',
            'requested' => 'badge-warning', 'accepted' => 'badge-success', 'refused' => 'badge-danger',
            'unpaid' => 'badge-light', 'paid' => 'badge-info', 'refunded' => 'badge-secondary', 'settled' => 'badge-success',
        ][$status] ?? 'badge-secondary';
    }

    /**
     * Cancels a ride (admin): the ride and its open bookings become cancelled; every paid booking is refunded in full to
     * the passenger's main wallet (one transaction per booking, as F5's event refunds; the line wallet/refund_carpool_{id}
     * is created once, so the run can be repeated). ['refunded' => n, 'amount' => [cur => sum], 'failed' => [id => why]]
     */
    public static function cancelRide(Firestore $db, $rideId, $reason, $by)
    {
        $out = ['refunded' => 0, 'amount' => [], 'failed' => []];
        $db->batch([$db->write('update', 'carpool_rides/' . $rideId, [
            'status' => 'cancelled', 'cancelledBy' => 'admin', 'cancelReason' => mb_substr((string)$reason, 0, 300),
            'cancelledAt' => Value::serverTimestamp(), 'cancelledByAdmin' => (string)$by, 'updatedAt' => Value::serverTimestamp(),
        ])]);
        foreach ($db->query('carpool_bookings', [['rideId', '==', $rideId]], [], 1000) as $r) {
            if (in_array($r['data']['status'] ?? '', ['cancelled', 'refused', 'completed'], true)) {
                continue;
            }
            try {
                $amount = self::refundBooking($db, $r['id'], 'ride_cancelled', $by);
                if ($amount !== null && $amount > 0) {
                    $out['refunded']++;
                    $cur = (string)($r['data']['currency'] ?? '');
                    $out['amount'][$cur] = ($out['amount'][$cur] ?? 0) + $amount;
                }
            } catch (\Throwable $e) {
                report($e);
                $out['failed'][$r['id']] = $e->getMessage();
            }
        }
        return $out;
    }

    /**
     * Cancels one booking and refunds it to the passenger's wallet when it was paid and not yet settled to the driver.
     * Returns the amount refunded (0 when nothing was due), or null when the booking was already closed.
     */
    public static function refundBooking(Firestore $db, $bookingId, $why, $by)
    {
        return $db->transaction(function ($t) use ($bookingId, $why, $by) {
            $doc = $t->get('carpool_bookings/' . $bookingId);
            if (!$doc || in_array($doc['data']['status'] ?? '', ['cancelled', 'refused', 'completed'], true)) {
                return null;
            }
            $b = $doc['data'];
            $now = Value::serverTimestamp();
            $paid = ($b['paymentStatus'] ?? '') === 'paid';
            $amount = $paid && is_numeric($b['total'] ?? null) ? round((float)$b['total'], 2) : 0.0;
            $upd = ['status' => 'cancelled', 'cancelledBy' => 'admin', 'cancelReason' => (string)$why, 'cancelledAt' => $now, 'updatedAt' => $now];
            // Firestore transactions read everything before the first write.
            $uid = (string)($b['passengerId'] ?? '');
            $refundPath = 'wallet/refund_carpool_' . $bookingId;
            $user = null;
            $refunded = false;
            if ($paid && $amount > 0) {
                if (!preg_match(self::ID, $uid)) {
                    throw new \RuntimeException('booking without a passenger');
                }
                $user = $t->get('users/' . $uid);
                if (!$user) {
                    throw new \RuntimeException('passenger not found');
                }
                $refunded = (bool)$t->get($refundPath);
            }
            $rideId = (string)($b['rideId'] ?? '');
            $ride = preg_match(self::ID, $rideId) && is_numeric($b['seats'] ?? null) ? $t->get('carpool_rides/' . $rideId) : null;
            if ($paid && $amount > 0) {
                if (!$refunded) {
                    $balance = is_numeric($user['data']['wallet_amount'] ?? null) ? (float)$user['data']['wallet_amount'] : 0;
                    $t->create($refundPath, [
                        'id' => 'refund_carpool_' . $bookingId, 'user_id' => $uid, 'amount' => $amount, 'isTopUp' => true,
                        'note' => self::REFUND_NOTE, 'payment_method' => 'Wallet', 'payment_status' => 'success',
                        'transactionUser' => 'customer', 'order_id' => $bookingId, 'serviceType' => self::FLAG, 'date' => $now,
                    ]);
                    $t->update('users/' . $uid, ['wallet_amount' => round($balance + $amount, 2)]);
                } else {
                    $amount = 0.0;
                }
                $upd['paymentStatus'] = 'refunded';
                $upd['refundedAt'] = $now;
                $upd['refundedBy'] = (string)$by;
            }
            $t->update('carpool_bookings/' . $bookingId, $upd);
            if ($ride) {
                $booked = max(0, (int)($ride['data']['bookedSeats'] ?? 0) - (int)$b['seats']);
                $t->update('carpool_rides/' . $rideId, ['bookedSeats' => $booked, 'updatedAt' => $now]);
            }
            return $amount;
        });
    }

    /* ------------------------------------------------------------------ the money job (D8–D10, user 9 Dec)
     * The app only changes statuses (the driver accepts / refuses / starts / finishes / cancels, the passenger cancels);
     * every 10 minutes `carpool:money` looks at each PAID booking and moves the money on the server:
     *   refused by the driver, cancelled by the driver or the admin, or its ride cancelled  -> refunded in full (wallet)
     *   still "requested" when the ride departs (D10)                                        -> refused, refunded in full
     *   cancelled by the passenger >= freeCancelHours before departure (D9)                   -> refunded in full
     *   cancelled by the passenger later                                                      -> kept; paid to the driver
     *   accepted (or a late cancel) on a completed ride                                       -> paid to the driver minus the commission
     * A refused / cancelled booking frees its seats once (seatsReleased). Fixed wallet line ids: never twice.
     */

    public static function decimals($currency)
    {
        return in_array(strtoupper((string)$currency), self::ZERO_DECIMAL, true) ? 0 : 2;
    }

    /**
     * What to do with a paid booking now: ['action' => refund|settle|release|none, 'why' => code, 'status' => new booking
     * status or null, 'release' => free the seats]. Pure: the job and its dry run both use it.
     */
    public static function decide(array $b, ?array $ride, array $settings, \DateTimeInterface $now)
    {
        $none = ['action' => 'none', 'why' => '', 'status' => null, 'release' => false];
        if (($b['paymentStatus'] ?? '') !== 'paid' || !$ride) {
            return $none;
        }
        $st = (string)($b['status'] ?? '');
        $rs = (string)($ride['status'] ?? '');
        $dep = ($ride['departureAt'] ?? null) instanceof \DateTimeInterface ? $ride['departureAt'] : null;
        $free = !in_array($st, ['refused', 'cancelled'], true) || !empty($b['seatsReleased']) ? false : true;
        $refund = function ($why, $status = null) use ($free) {
            return ['action' => 'refund', 'why' => $why, 'status' => $status, 'release' => $free || $status !== null];
        };
        if ($st === 'refused') {
            return $refund('refused');
        }
        if ($st === 'cancelled') {
            $by = (string)($b['cancelledBy'] ?? '');
            if ($by !== 'passenger') {
                return $refund($by === 'driver' ? 'driver_cancelled' : 'cancelled');
            }
            $at = ($b['cancelledAt'] ?? null) instanceof \DateTimeInterface ? $b['cancelledAt'] : null;
            $hours = is_numeric($settings['freeCancelHours'] ?? null) ? (float)$settings['freeCancelHours'] : 24;
            if ($at && $dep && $at->getTimestamp() <= $dep->getTimestamp() - (int)round($hours * 3600)) {
                return $refund('passenger_cancelled');
            }
            if ($rs === 'cancelled') {
                return $refund('ride_cancelled');
            }
            if ($rs === 'completed') {
                return ['action' => 'settle', 'why' => 'late_cancel', 'status' => null, 'release' => $free];
            }
            return $free ? ['action' => 'release', 'why' => 'late_cancel', 'status' => null, 'release' => true] : $none;
        }
        if (in_array($st, ['requested', 'accepted'], true) && $rs === 'cancelled') {
            return $refund('ride_cancelled', 'cancelled');
        }
        if ($st === 'requested' && $dep && $dep->getTimestamp() <= $now->getTimestamp()) {
            return $refund('no_answer', 'refused');
        }
        if (in_array($st, ['accepted', 'completed'], true) && $rs === 'completed') {
            return ['action' => 'settle', 'why' => 'completed', 'status' => 'completed', 'release' => false];
        }
        return $none;
    }

    /** The paid bookings that need something now: [bookingId => ['booking' => [], 'ride' => [], 'plan' => decide()]]. */
    public static function due(Firestore $db, \DateTimeInterface $now)
    {
        $bookings = [];
        foreach ($db->query('carpool_bookings', [['paymentStatus', '==', 'paid']], [], 5000) as $r) {
            $bookings[$r['id']] = $r['data'];
        }
        $rideIds = array_values(array_unique(array_filter(array_map(function ($b) { return (string)($b['rideId'] ?? ''); }, $bookings),
            function ($id) { return preg_match(self::ID, $id); })));
        $rides = [];
        foreach (array_chunk($rideIds, 100) as $chunk) {
            foreach ($db->getMany(array_map(function ($id) { return 'carpool_rides/' . $id; }, $chunk)) as $path => $doc) {
                if ($doc) {
                    $rides[substr($path, strlen('carpool_rides/'))] = $doc['data'];
                }
            }
        }
        $settings = [];
        $out = [];
        foreach ($bookings as $id => $b) {
            $ride = $rides[$b['rideId'] ?? ''] ?? null;
            $sec = (string)($ride['sectionId'] ?? ($b['sectionId'] ?? ''));
            if (!isset($settings[$sec])) {
                $settings[$sec] = self::settings($db, $sec);
            }
            $plan = self::decide($b, $ride, $settings[$sec], $now);
            if ($plan['action'] !== 'none') {
                $out[$id] = ['booking' => $b, 'ride' => $ride, 'plan' => $plan];
            }
        }
        return $out;
    }

    /**
     * Does what decide() says for one booking, in ONE transaction on fresh data (the booking, its ride, the wallet owner
     * and the fixed wallet line). Returns the action done ('refund' | 'settle' | 'release' | 'none').
     */
    public static function process(Firestore $db, $bookingId, \DateTimeInterface $now)
    {
        if (!preg_match(self::ID, (string)$bookingId)) {
            return 'none';
        }
        $settingsCache = [];
        return $db->transaction(function ($t) use ($db, $bookingId, $now, &$settingsCache) {
            $doc = $t->get('carpool_bookings/' . $bookingId);
            $b = $doc['data'] ?? null;
            $rideId = (string)($b['rideId'] ?? '');
            $ride = $b && preg_match(self::ID, $rideId) ? $t->get('carpool_rides/' . $rideId) : null;
            if (!$b || !$ride) {
                return 'none';
            }
            $sec = (string)($ride['data']['sectionId'] ?? ($b['sectionId'] ?? ''));
            $settingsCache[$sec] = $settingsCache[$sec] ?? self::settings($db, $sec);
            $plan = self::decide($b, $ride['data'], $settingsCache[$sec], $now);
            if ($plan['action'] === 'none') {
                return 'none';
            }
            $cur = (string)($b['currency'] ?? '');
            $d = self::decimals($cur);
            $total = is_numeric($b['total'] ?? null) ? round((float)$b['total'], $d) : 0;
            $nowV = Value::serverTimestamp();
            $upd = ['updatedAt' => $nowV];
            // reads first (Firestore transactions read everything before the first write)
            $owner = null;
            $line = null;
            $linePath = '';
            $uid = '';
            if ($plan['action'] === 'refund' && $total > 0) {
                $uid = (string)($b['passengerId'] ?? '');
                $linePath = 'wallet/refund_carpool_' . $bookingId;
                $owner = preg_match(self::ID, $uid) ? $t->get('users/' . $uid) : null;
                if (!$owner) {
                    throw new \RuntimeException('passenger not found');
                }
                $line = $t->get($linePath);
            } elseif ($plan['action'] === 'settle') {
                $uid = (string)($b['driverId'] ?? ($ride['data']['driverId'] ?? ''));
                $linePath = 'wallet/earning_carpool_' . $bookingId;
                $owner = preg_match(self::ID, $uid) ? $t->get('users/' . $uid) : null;
                if (!$owner) {
                    throw new \RuntimeException('driver not found');
                }
                $line = $t->get($linePath);
            }
            if ($plan['action'] === 'refund') {
                if ($total > 0 && !$line) {
                    $bal = is_numeric($owner['data']['wallet_amount'] ?? null) ? (float)$owner['data']['wallet_amount'] : 0;
                    $t->create($linePath, [
                        'id' => 'refund_carpool_' . $bookingId, 'user_id' => $uid, 'amount' => $total, 'isTopUp' => true,
                        'note' => self::REFUND_NOTE, 'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'customer',
                        'order_id' => $bookingId, 'serviceType' => self::FLAG, 'date' => $nowV,
                    ]);
                    $t->update('users/' . $uid, ['wallet_amount' => round($bal + $total, $d)]);
                }
                $upd += ['paymentStatus' => 'refunded', 'refundedAt' => $nowV, 'refundedBy' => 'system', 'refundReason' => $plan['why']];
                if ($plan['status'] !== null) {
                    $upd['status'] = $plan['status'];
                    if ($plan['status'] === 'refused') {
                        $upd += ['refusedBy' => 'system', 'refusedAt' => $nowV];
                    } else {
                        $upd += ['cancelledBy' => 'driver', 'cancelReason' => 'ride_cancelled', 'cancelledAt' => $nowV];
                    }
                }
            } elseif ($plan['action'] === 'settle') {
                $commission = is_numeric($b['commission'] ?? null) ? round((float)$b['commission'], $d) : 0;
                $earning = max(0, round($total - $commission, $d));
                if ($earning > 0 && !$line) {
                    $bal = is_numeric($owner['data']['wallet_amount'] ?? null) ? (float)$owner['data']['wallet_amount'] : 0;
                    $t->create($linePath, [
                        'id' => 'earning_carpool_' . $bookingId, 'user_id' => $uid, 'amount' => $earning, 'isTopUp' => true,
                        'note' => self::EARNING_NOTE, 'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'customer',
                        'order_id' => $bookingId, 'serviceType' => self::FLAG, 'date' => $nowV,
                    ]);
                    $t->update('users/' . $uid, ['wallet_amount' => round($bal + $earning, $d)]);
                }
                $upd += ['paymentStatus' => 'settled', 'settledAt' => $nowV, 'driverEarning' => $earning, 'settleReason' => $plan['why']];
                if ($plan['status'] !== null) {
                    $upd['status'] = $plan['status'];
                }
            }
            if ($plan['release'] && empty($b['seatsReleased'])) {
                $upd['seatsReleased'] = true;
                $booked = max(0, (int)($ride['data']['bookedSeats'] ?? 0) - max(0, (int)($b['seats'] ?? 0)));
                $t->update('carpool_rides/' . $rideId, ['bookedSeats' => $booked, 'updatedAt' => $nowV]);
            }
            $t->update('carpool_bookings/' . $bookingId, $upd);
            return $plan['action'];
        });
    }

    /** D11: published / ongoing, departed more than NOT_FINISHED_HOURS ago (the driver never pressed Finish). */
    public static function notFinished(array $ride, \DateTimeInterface $now)
    {
        $dep = ($ride['departureAt'] ?? null) instanceof \DateTimeInterface ? $ride['departureAt'] : null;
        return in_array($ride['status'] ?? 'published', ['published', 'ongoing'], true) && $dep
            && $dep->getTimestamp() <= $now->getTimestamp() - self::NOT_FINISHED_HOURS * 3600;
    }

    /**
     * D11: the admin marks a departed ride as completed (the driver never pressed Finish). Only the ride changes, in one
     * transaction; carpool:money then pays the driver for the accepted bookings and refunds the unanswered ones (D10).
     * Returns true, or false when the ride is closed or has not departed yet.
     */
    public static function completeRide(Firestore $db, $rideId, $by, \DateTimeInterface $now)
    {
        return $db->transaction(function ($t) use ($rideId, $by, $now) {
            $doc = $t->get('carpool_rides/' . $rideId);
            $r = $doc['data'] ?? null;
            $dep = ($r['departureAt'] ?? null) instanceof \DateTimeInterface ? $r['departureAt'] : null;
            if (!$r || !in_array($r['status'] ?? 'published', ['published', 'ongoing'], true) || !$dep || $dep->getTimestamp() > $now->getTimestamp()) {
                return false;
            }
            $v = Value::serverTimestamp();
            $t->update('carpool_rides/' . $rideId, ['status' => 'completed', 'completedBy' => 'admin', 'completedByAdmin' => (string)$by, 'completedAt' => $v, 'updatedAt' => $v]);
            return true;
        });
    }

    /** 'approved' | 'pending' | '' (never sent): Poolmate's approved / pending users. */
    public static function verifyState(array $u = null)
    {
        $v = $u['carpoolDocumentVerify'] ?? null;
        return $v === true ? 'approved' : ($v === false ? 'pending' : '');
    }

    /** The customer's travel preferences as [topic => text] (Poolmate's sentences), only the known codes. */
    public static function preferences(array $u = null)
    {
        $out = [];
        $p = is_array($u['carpoolPreferences'] ?? null) ? $u['carpoolPreferences'] : [];
        foreach (self::PREFERENCES as $topic => $codes) {
            if (in_array($p[$topic] ?? null, $codes, true)) {
                $out[$topic] = trans('lang.cp_pref_' . $topic . '_' . $p[$topic]);
            }
        }
        return $out;
    }

    public static function newId()
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(24))), 0, 20);
    }
}
