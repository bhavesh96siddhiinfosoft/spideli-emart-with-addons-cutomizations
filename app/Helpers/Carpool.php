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
 * Collections (the app and the website server write rides and bookings; the admin reviews and cancels):
 *   carpool_settings/{regionId}   settings per region (defaults below)
 *   carpool_vehicles/{id}         a driver's car (Car Make / Car Model / Vehicle Type of the Carpool section), reviewed
 *   carpool_rides/{id}            a published ride (Poolmate's `booking`)
 *   carpool_bookings/{id}         a passenger's seats on a ride (Poolmate's `bookedUser`), top-level for the lists
 *   carpool_reviews/{id}          ratings after a ride
 * A carpool driver is a customer (users/{uid}) with carpoolDriver: true; their documents are the Document Management
 * type "carpool" (documents_verify/{uid}), approved = users.carpoolDocumentVerify (not isDocumentVerify, the badge).
 */
class Carpool
{
    const FLAG = 'carpool-service';
    const SERVICE_NAME = 'Carpool Service';
    const ID = '/^[A-Za-z0-9_-]{1,128}$/';
    const RIDE_STATUSES = ['published', 'ongoing', 'completed', 'cancelled'];
    const BOOKING_STATUSES = ['requested', 'accepted', 'refused', 'cancelled', 'completed'];
    const PAYMENT_STATUSES = ['unpaid', 'paid', 'refunded', 'settled'];
    const VEHICLE_STATUSES = ['pending', 'approved', 'refused'];
    const REFUND_NOTE = 'Carpool seat refunded';

    public static function defaultSettings()
    {
        return [
            'searchRadiusKm' => 10,
            'priceVariationPercent' => 30,
            'hoursBetweenRides' => 2,
            'maxSeats' => 6,
            'freeCancellationHours' => 24,
            'womenOnlyAllowed' => true,
            'bookingNeedsVerification' => false,
            'autoAccept' => false,
        ];
    }

    /** A region's settings, the defaults for what is not saved. */
    public static function settings($db, $regionId)
    {
        $s = [];
        if (is_string($regionId) && preg_match(self::ID, $regionId)) {
            $doc = $db->get('carpool_settings/' . $regionId);
            $s = $doc['data'] ?? [];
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
            'pending' => 'badge-warning', 'approved' => 'badge-success',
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

    public static function newId()
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(24))), 0, 20);
    }
}
