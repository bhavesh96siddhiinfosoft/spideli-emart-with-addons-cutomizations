<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Value;

/**
 * Car Rental marketplace (client's point 79, answers 28 Dec 2026; decisions R1-R14 in the admin's docs/CAR-RENTAL-PLAN.md). It
 * replaces the old Rental service (type + package, Spideli finds a driver). Owners post their vehicles: DRIVERS in the driver
 * app (users role driver, the Rental section) and RENTAL COMPANIES in the Store panel (as the transport companies). The admin
 * approves the companies and every listing, and Spideli holds the money until the car is returned.
 *
 *   rental_companies/{id}  as tr_companies: name, legalName, registrationNumber, description, logo, email, phone, address, city,
 *                          sectionId, regionId, isActive, authorId (its Store panel login, users/{uid} role "rental_company",
 *                          companyId), verification {status, reason, at, by}, isDocumentVerify, adminCommission {percent} (R10)
 *   rental_listings/{id}   ownerType driver | company, ownerId (the driver's uid, or the company id), companyId, regionId,
 *                          sectionId, currency, vehicleTypeId, makeName, modelName, year, color, plate, seats, gearbox, fuel,
 *                          features [ids of rental_features], photos [], description, withoutDriver, withDriver (R1),
 *                          prices {dayNoDriver, dayWithDriver, hour, hourMin, deliveryFee, deposit, extraHour, extraKm, kmPerDay},
 *                          location {address, city, latitude, longitude}, delivery (bool), instantBooking (R8),
 *                          documents {registration {url}, insurance {url, expiresAt}, inspection {url, expiresAt}} (R3),
 *                          status pending | approved | refused | hidden, review {reason, at, by}, hiddenReason, rating, reviewsCount
 *   rental_blocks/{listingId}_{Ymd}   the days the owner blocked (R7; Store panel / driver app)
 *   rental_bookings/{id}   (website / app) code, listingId, ownerType, ownerId, companyId, customerId, regionId, sectionId,
 *                          currency, withDriver, unit day | hour, units, unitPrice, price (units x unitPrice), deliveryFee,
 *                          total (price + deliveryFee), deposit (R11, self-drive only), startAt, endAt, acceptBy, purpose,
 *                          destination (R7), licence {url} (self-drive), delivery {address}, paymentStatus pending | paid |
 *                          refunded | settled, depositStatus none | held | released | claimed | refunded, status requested |
 *                          accepted | refused | expired | cancelled | picked_up | returned | disputed | completed, cancelledBy
 *                          customer | owner | admin, cancelledAt, pickup / return {photos, fuel, km, at, by}, returnedAt,
 *                          damage {reported, reportedAt, note, photos, claimed, decision {toOwner, note, by, at}} (R11),
 *                          extras [{kind hour | km, qty, amount, paid, settled}] (R14), review {rating, comment} (R13)
 *   rental_features/{id}   name, active, order (R4: the features the owners tick)
 *   rental_settings/{regionId}  commissionPercent, acceptMinutes, freeCancelHours, damageHours, hourMin, inspectionRequired,
 *                          minWithdrawal
 *   rental_withdrawals/{rmw_...}  the companies' withdrawal requests (App\Helpers\RentalWithdrawal; drivers use the existing
 *                          driver payouts)
 *
 * The money (R10-R12, R14) is moved only on the server, by `rental:market` (every 10 minutes) through process(): main Spideli
 * wallet lines (wallet/{...}) with fixed ids, so nothing is ever paid twice. The owner paid is always read from the LISTING
 * (and the company's login), never from the booking.
 */
class Rental
{
    const FLAG = 'rental-service';
    const ID = '/^[A-Za-z0-9_-]{1,128}$/';
    const COMPANIES = 'rental_companies';
    const LISTINGS = 'rental_listings';
    const BOOKINGS = 'rental_bookings';
    const BLOCKS = 'rental_blocks';
    const FEATURES = 'rental_features';
    const SETTINGS = 'rental_settings';
    const WITHDRAWALS = 'rental_withdrawals';
    const REVIEW = ['pending', 'approved', 'refused'];
    const LISTING_STATUSES = ['pending', 'approved', 'refused', 'hidden'];
    const BOOKING_STATUSES = ['requested', 'accepted', 'refused', 'expired', 'cancelled', 'picked_up', 'returned', 'disputed', 'completed'];
    const OWNER_TYPES = ['driver', 'company'];
    const GEARBOXES = ['automatic', 'manual'];
    const FUELS = ['petrol', 'diesel', 'hybrid', 'electric', 'gas'];
    const PURPOSES = ['personal', 'business', 'event', 'airport', 'moving', 'tourism', 'other'];
    /** Document Management type of the companies' documents (as Travel): documents_verify/{owner uid}; all approved = users.rentalDocumentVerify. */
    const DOC_TYPE = 'rental';
    const VERIFY_FIELD = 'rentalDocumentVerify';
    const COMPANY_ROLE = 'rental_company';
    const NOTE_REFUND = 'Car rental refunded';
    const NOTE_EARNING = 'Car rental earning';
    const NOTE_DEPOSIT = 'Car rental deposit returned';
    const NOTE_DAMAGE = 'Car rental damage (deposit)';
    const NOTE_EXTRA = 'Car rental extra';

    /* ------------------------------------------------------------------ sections, scope */

    public static function sections($db)
    {
        $out = [];
        foreach ($db->query('sections', [['serviceTypeFlag', '==', self::FLAG]]) as $r) {
            $out[$r['id']] = (string)($r['data']['name'] ?? $r['id']);
        }
        asort($out);
        return $out;
    }

    public static function currentSection(array $sections)
    {
        $id = (string)($_COOKIE['section_id'] ?? '');
        return ($_COOKIE['service_type'] ?? '') === self::FLAG && isset($sections[$id]) ? $id : '';
    }

    public static function visible(array $doc, $sectionId, array $allowedRegions)
    {
        return Travel::visible($doc, $sectionId, $allowedRegions);
    }

    /* ------------------------------------------------------------------ settings per region */

    public static function defaultSettings()
    {
        return ['commissionPercent' => 0, 'acceptMinutes' => 120, 'freeCancelHours' => 48, 'damageHours' => 24, 'hourMin' => 2,
            'inspectionRequired' => false, 'minWithdrawal' => null];
    }

    public static function settings($db, $regionId)
    {
        $s = is_string($regionId) && preg_match(self::ID, $regionId) ? ($db->get(self::SETTINGS . '/' . $regionId)['data'] ?? []) : [];
        return self::clean($s);
    }

    public static function clean(array $s)
    {
        $d = self::defaultSettings();
        $int = function ($k, $min, $max) use ($s, $d) {
            return is_numeric($s[$k] ?? null) ? max($min, min($max, (int)$s[$k])) : $d[$k];
        };
        return [
            'commissionPercent' => is_numeric($s['commissionPercent'] ?? null) ? max(0, min(100, RealEstate::num($s['commissionPercent']))) : 0,
            'acceptMinutes' => $int('acceptMinutes', 5, 2880),
            'freeCancelHours' => $int('freeCancelHours', 0, 720),
            'damageHours' => $int('damageHours', 1, 168),
            'hourMin' => $int('hourMin', 1, 24),
            'inspectionRequired' => ($s['inspectionRequired'] ?? false) === true,
            'minWithdrawal' => is_numeric($s['minWithdrawal'] ?? null) && (float)$s['minWithdrawal'] > 0 ? RealEstate::num($s['minWithdrawal']) : null,
            'saved' => !empty($s),
        ];
    }

    /* ------------------------------------------------------------------ commission (R10) */

    public static function ownRate(array $company = null)
    {
        $p = $company['adminCommission']['percent'] ?? null;
        return is_numeric($p) && $p >= 0 && $p <= 100 ? RealEstate::num($p) : null;
    }

    /** ['percent', 'source' => company | region | none]: a company's own rate, else the region's (drivers: the region's). */
    public static function rate(array $company = null, array $settings = null)
    {
        if (($own = self::ownRate($company)) !== null) {
            return ['percent' => $own, 'source' => 'company'];
        }
        $p = (float)($settings['commissionPercent'] ?? 0);
        return $p > 0 ? ['percent' => $p, 'source' => 'region'] : ['percent' => 0, 'source' => 'none'];
    }

    public static function decimals($currency)
    {
        return Carpool::decimals($currency);
    }

    /* ------------------------------------------------------------------ documents (Document Management, type "rental") */

    /**
     * Where a company's documents stand: the enabled Document Management documents of type "rental" against what its owner
     * sent (documents_verify/{authorId}). ['rows' => [[id, title, status missing|uploaded|approved|rejected]], 'complete' (every one
     * approved; none asked = complete), 'missing' [titles], 'pending', 'refused', 'asked'].
     */
    public static function docState($db, array $company)
    {
        return self::docStates($db, [($company['id'] ?? '_') => $company])[($company['id'] ?? '_')];
    }

    /** docState() for many companies at once (one query of the documents asked, one read of all the owners' uploads). */
    public static function docStates($db, array $companies)
    {
        $asked = [];
        foreach ($db->query('documents', [['type', '==', self::DOC_TYPE], ['enable', '==', true]], [], 100) as $r) {
            $asked[$r['id']] = trim((string)($r['data']['title'] ?? $r['id']));
        }
        asort($asked, SORT_NATURAL | SORT_FLAG_CASE);
        $paths = [];
        foreach ($companies as $c) {
            if (preg_match(self::ID, (string)($c['authorId'] ?? ''))) {
                $paths[] = 'documents_verify/' . $c['authorId'];
            }
        }
        $uploads = $paths ? $db->getMany(array_values(array_unique($paths))) : [];
        $out = [];
        foreach ($companies as $key => $c) {
            $sent = [];
            $v = $uploads['documents_verify/' . ($c['authorId'] ?? '')] ?? null;
            foreach ((array)($v['data']['documents'] ?? []) as $d) {
                if (is_array($d) && isset($d['documentId'])) {
                    $sent[(string)$d['documentId']] = $d;
                }
            }
            $rows = $missing = [];
            $pending = $refused = $approved = 0;
            foreach ($asked as $id => $title) {
                $d = $sent[$id] ?? null;
                $has = $d && ((string)($d['frontImage'] ?? '') !== '' || (string)($d['backImage'] ?? '') !== '');
                $st = $has ? (in_array($d['status'] ?? '', ['approved', 'rejected', 'uploaded'], true) ? $d['status'] : 'uploaded') : 'missing';
                $rows[] = ['id' => $id, 'title' => $title, 'status' => $st];
                if ($st === 'missing') {
                    $missing[] = $title;
                }
                $pending += $st === 'uploaded' ? 1 : 0;
                $refused += $st === 'rejected' ? 1 : 0;
                $approved += $st === 'approved' ? 1 : 0;
            }
            $out[$key] = ['rows' => $rows, 'complete' => !$missing && !$pending && !$refused, 'missing' => $missing, 'pending' => $pending,
                'refused' => $refused, 'approved' => $approved, 'asked' => count($asked)];
        }
        return $out;
    }

    /**
     * The company's approval follows its documents (as Travel: approved documents = verified): every enabled
     * "rental" document approved -> approved + isDocumentVerify (its login told once); otherwise an approved company goes back to
     * "to check". Untouched: a company refused by hand, and a company when no document is asked at all (then the admin approves
     * it on its page). Returns the company as it is now.
     */
    public static function syncVerification($db, array $company, array $docState)
    {
        $vs = self::verification($company);
        if ($vs === 'refused' || empty($company['id']) || !$docState['asked']) {
            return $company;
        }
        $ok = $docState['complete'];
        $isOk = $vs === 'approved' && ($company['isDocumentVerify'] ?? false) === true;
        if ($ok === $isOk) {
            return $company;
        }
        $status = $ok ? 'approved' : 'pending';
        $db->batch([$db->write('update', self::COMPANIES . '/' . $company['id'], [
            'verification' => ['status' => $status, 'reason' => '', 'at' => \App\Finance\Value::serverTimestamp(), 'by' => 'documents'],
            'isDocumentVerify' => $ok, 'updatedAt' => \App\Finance\Value::serverTimestamp(),
        ])]);
        if ($ok && preg_match(self::ID, (string)($company['authorId'] ?? ''))) {
            (new \App\Finance\Notifier($db))->send((string)$company['authorId'], 'rm_company_approved', ['company' => (string)($company['name'] ?? ''), 'reason' => ''],
                ['companyId' => (string)$company['id']]);
        }
        $company['verification'] = ['status' => $status, 'reason' => '', 'by' => 'documents'];
        $company['isDocumentVerify'] = $ok;
        return $company;
    }

    /** The placeholder image of the panel (settings/placeHolderImage, as the stores' list), or ''. */
    public static function placeholder($db)
    {
        $p = $db->get('settings/placeHolderImage');
        return (string)($p['data']['image'] ?? '');
    }

    /* ------------------------------------------------------------------ display */

    public static function verification(array $company)
    {
        return Travel::verification($company);
    }

    public static function listingState(array $l)
    {
        return in_array($l['status'] ?? '', self::LISTING_STATUSES, true) ? $l['status'] : 'pending';
    }

    public static function bookingState(array $b)
    {
        return in_array($b['status'] ?? '', self::BOOKING_STATUSES, true) ? $b['status'] : 'requested';
    }

    public static function vehicleName(array $l)
    {
        $n = trim((string)($l['makeName'] ?? '') . ' ' . (string)($l['modelName'] ?? ''));
        return trim($n . (!empty($l['year']) ? ' (' . $l['year'] . ')' : '')) ?: (string)($l['id'] ?? '');
    }

    public static function amount($v, $currency = '')
    {
        return RealEstate::amount($v, $currency);
    }

    public static function display($at, $format = 'd M Y, H:i')
    {
        return Travel::display($at, $format);
    }

    public static function badge($status)
    {
        return ['pending' => 'badge-warning', 'approved' => 'badge-success', 'refused' => 'badge-danger', 'hidden' => 'badge-secondary',
            'requested' => 'badge-warning', 'accepted' => 'badge-info', 'expired' => 'badge-secondary', 'cancelled' => 'badge-secondary',
            'picked_up' => 'badge-primary', 'returned' => 'badge-info', 'disputed' => 'badge-danger', 'completed' => 'badge-success',
            'paid' => 'badge-info', 'refunded' => 'badge-secondary', 'settled' => 'badge-success', 'held' => 'badge-warning',
            'released' => 'badge-success', 'claimed' => 'badge-danger'][$status] ?? 'badge-light';
    }

    /** The insurance's end date of a listing, or null. */
    public static function insuranceEnd(array $l)
    {
        $at = $l['documents']['insurance']['expiresAt'] ?? null;
        return $at instanceof \DateTimeInterface ? $at : null;
    }

    /** What is missing before a listing can be approved (R3): [lang keys]. */
    public static function listingProblems(array $l, array $settings, \DateTimeInterface $now)
    {
        $p = [];
        $docs = is_array($l['documents'] ?? null) ? $l['documents'] : [];
        if (empty($docs['registration']['url'])) {
            $p[] = 'rm_missing_registration';
        }
        if (empty($docs['insurance']['url'])) {
            $p[] = 'rm_missing_insurance';
        } elseif (!($end = self::insuranceEnd($l)) || $end < $now) {
            $p[] = 'rm_insurance_expired';
        }
        if ($settings['inspectionRequired'] && empty($docs['inspection']['url'])) {
            $p[] = 'rm_missing_inspection';
        }
        if (empty($l['withoutDriver']) && empty($l['withDriver'])) {
            $p[] = 'rm_missing_mode';
        }
        $pr = is_array($l['prices'] ?? null) ? $l['prices'] : [];
        if ((!empty($l['withoutDriver']) && (float)($pr['dayNoDriver'] ?? 0) <= 0) || (!empty($l['withDriver']) && (float)($pr['dayWithDriver'] ?? 0) <= 0)) {
            $p[] = 'rm_missing_price';
        }
        if (empty($l['photos'])) {
            $p[] = 'rm_missing_photos';
        }
        return $p;
    }

    /* ------------------------------------------------------------------ the money (R10-R12, R14) */

    /**
     * What to do with a booking now. Pure (the job and the tests use it): ['action' => refund | late_cancel | settle | release
     * | complete | dispute | none, 'why' => code, 'status' => the booking's new status or null].
     */
    public static function decide(array $b, array $settings, \DateTimeInterface $now)
    {
        $none = ['action' => 'none', 'why' => '', 'status' => null];
        $pay = (string)($b['paymentStatus'] ?? '');
        $st = self::bookingState($b);
        if ($pay === 'paid') {
            if ($st === 'requested') {
                $by = $b['acceptBy'] ?? null;
                return $by instanceof \DateTimeInterface && $now >= $by ? ['action' => 'refund', 'why' => 'not_answered', 'status' => 'expired'] : $none;
            }
            if ($st === 'refused' || $st === 'expired') {
                return ['action' => 'refund', 'why' => $st, 'status' => null];
            }
            if ($st === 'cancelled') {
                if (($b['cancelledBy'] ?? '') !== 'customer') {
                    return ['action' => 'refund', 'why' => 'cancelled_by_' . (($b['cancelledBy'] ?? '') === 'admin' ? 'admin' : 'owner'), 'status' => null];
                }
                $start = $b['startAt'] ?? null;
                $at = $b['cancelledAt'] ?? null;
                $at = $at instanceof \DateTimeInterface ? $at : $now;
                $free = !$start instanceof \DateTimeInterface
                    || $at->getTimestamp() <= $start->getTimestamp() - 3600 * (int)$settings['freeCancelHours'];
                return $free ? ['action' => 'refund', 'why' => 'free_cancel', 'status' => null] : ['action' => 'late_cancel', 'why' => 'late_cancel', 'status' => null];
            }
            if (in_array($st, ['returned', 'disputed', 'completed'], true)) {
                return ['action' => 'settle', 'why' => 'returned', 'status' => null];
            }
            return $none;
        }
        if ($pay === 'settled' && $st === 'returned') {
            $deposit = (float)($b['deposit'] ?? 0);
            if ($deposit <= 0 || ($b['depositStatus'] ?? '') !== 'held') {
                return ['action' => 'complete', 'why' => 'no_deposit', 'status' => 'completed'];
            }
            if (!empty($b['damage']['reported'])) {
                return ['action' => 'dispute', 'why' => 'damage_reported', 'status' => 'disputed'];
            }
            $ret = $b['returnedAt'] ?? null;
            if ($ret instanceof \DateTimeInterface && $now->getTimestamp() >= $ret->getTimestamp() + 3600 * (int)$settings['damageHours']) {
                return ['action' => 'release', 'why' => 'no_damage', 'status' => 'completed'];
            }
        }
        return $none;
    }

    /** The extras paid by the customer and not yet paid to the owner: [index => extra]. */
    public static function extrasDue(array $b)
    {
        $out = [];
        foreach ((array)($b['extras'] ?? []) as $i => $x) {
            if (is_array($x) && ($x['paid'] ?? false) === true && empty($x['settled']) && (float)($x['amount'] ?? 0) > 0) {
                $out[$i] = $x;
            }
        }
        return $out;
    }

    /** The money of a decision: [customer => refund, owner => gross kept for the owner]; commission taken on the owner's part. */
    public static function split(array $b, $action, $d)
    {
        $total = round((float)($b['total'] ?? 0), $d);
        $deposit = ($b['depositStatus'] ?? '') === 'held' ? round((float)($b['deposit'] ?? 0), $d) : 0;
        if ($action === 'refund') {
            return ['customer' => round($total + $deposit, $d), 'owner' => 0, 'deposit' => $deposit];
        }
        if ($action === 'late_cancel') {   // R12: one day's (or one hour's) price kept for the owner
            $keep = min(round((float)($b['unitPrice'] ?? 0), $d), round((float)($b['price'] ?? $total), $d), $total);
            return ['customer' => round($total - $keep + $deposit, $d), 'owner' => max(0, $keep), 'deposit' => $deposit];
        }
        if ($action === 'settle') {
            return ['customer' => 0, 'owner' => $total, 'deposit' => 0];
        }
        if ($action === 'release') {
            return ['customer' => $deposit, 'owner' => 0, 'deposit' => $deposit];
        }
        return ['customer' => 0, 'owner' => 0, 'deposit' => 0];
    }

    /** Bookings that may need the job: paid, or settled and returned, or with an extra to pay out. [id => data] */
    public static function due(Firestore $db, \DateTimeInterface $now)
    {
        $out = [];
        $cache = [];
        foreach (['paid', 'settled'] as $pay) {
            foreach ($db->query(self::BOOKINGS, [['paymentStatus', '==', $pay]], [], 5000) as $r) {
                $rid = (string)($r['data']['regionId'] ?? '');
                $cache[$rid] = $cache[$rid] ?? self::settings($db, $rid);
                if (self::decide($r['data'], $cache[$rid], $now)['action'] !== 'none' || self::extrasDue($r['data'])) {
                    $out[$r['id']] = $r['data'];
                }
            }
        }
        return $out;
    }

    /**
     * Applies decide() and pays the extras of one booking, in one transaction. Returns the action done ('none' when nothing).
     * Wallet lines: refund_rental_{id} (customer), earning_rental_{id} (owner), deposit_rental_{id} (customer),
     * extra_rental_{id}_{i} (owner); a line that exists is never written again.
     */
    public static function process(Firestore $db, $bookingId, \DateTimeInterface $now)
    {
        if (!preg_match(self::ID, (string)$bookingId)) {
            return 'none';
        }
        $doc = $db->get(self::BOOKINGS . '/' . $bookingId);
        $settings = self::settings($db, (string)($doc['data']['regionId'] ?? ''));
        return $db->transaction(function ($t) use ($bookingId, $now, $settings) {
            $doc = $t->get(self::BOOKINGS . '/' . $bookingId);
            $b = $doc['data'] ?? null;
            if (!$b) {
                return 'none';
            }
            $plan = self::decide($b, $settings, $now);
            $extras = self::extrasDue($b);
            if ($plan['action'] === 'none' && !$extras) {
                return 'none';
            }
            $d = self::decimals((string)($b['currency'] ?? ''));
            $nowV = Value::serverTimestamp();
            // the owner, from the listing (never from the booking)
            $listing = preg_match(self::ID, (string)($b['listingId'] ?? '')) ? $t->get(self::LISTINGS . '/' . $b['listingId']) : null;
            $l = $listing['data'] ?? [];
            $company = null;
            $ownerUid = '';
            if (($l['ownerType'] ?? '') === 'company') {
                $company = preg_match(self::ID, (string)($l['companyId'] ?? '')) ? ($t->get(self::COMPANIES . '/' . $l['companyId'])['data'] ?? null) : null;
                $ownerUid = (string)($company['authorId'] ?? '');
            } elseif (($l['ownerType'] ?? '') === 'driver') {
                $ownerUid = (string)($l['ownerId'] ?? '');
            }
            $customerUid = (string)($b['customerId'] ?? '');
            $pct = self::rate($company, $settings)['percent'];
            $money = self::split($b, $plan['action'], $d);
            $commission = round($money['owner'] * $pct / 100, $d);
            // [uid => [[lineId, amount, note, transactionUser]]]
            $credits = [];
            $add = function ($uid, $line, $amount, $note, $who) use (&$credits) {
                if ($amount > 0) {
                    $credits[$uid][] = [$line, $amount, $note, $who];
                }
            };
            $ownerWho = ($l['ownerType'] ?? '') === 'company' ? 'company' : 'driver';
            if ($money['customer'] > 0) {
                $add($customerUid, $plan['action'] === 'release' ? 'deposit_rental_' . $bookingId : 'refund_rental_' . $bookingId, $money['customer'],
                    $plan['action'] === 'release' ? self::NOTE_DEPOSIT : self::NOTE_REFUND, 'customer');
            }
            if ($money['owner'] > 0) {
                $add($ownerUid, 'earning_rental_' . $bookingId, max(0, round($money['owner'] - $commission, $d)), self::NOTE_EARNING, $ownerWho);
            }
            $extraFields = [];
            $extraCommission = 0;
            if ($extras) {
                $list = array_values((array)($b['extras'] ?? []));
                foreach ($extras as $i => $x) {
                    $gross = round((float)$x['amount'], $d);
                    $c = round($gross * $pct / 100, $d);
                    $extraCommission += $c;
                    $add($ownerUid, 'extra_rental_' . $bookingId . '_' . $i, max(0, round($gross - $c, $d)), self::NOTE_EXTRA, $ownerWho);
                    $list[$i]['settled'] = true;
                    $list[$i]['commission'] = $c;
                }
                $extraFields = ['extras' => $list];
            }
            // reads (users and lines) before any write
            $users = $lines = [];
            foreach ($credits as $uid => $rows) {
                if (!preg_match(self::ID, (string)$uid)) {
                    throw new \RuntimeException('rental booking ' . $bookingId . ': ' . ($uid === $customerUid ? 'customer' : 'owner') . ' not found');
                }
                $users[$uid] = $t->get('users/' . $uid);
                if (!$users[$uid]) {
                    throw new \RuntimeException('rental booking ' . $bookingId . ': user not found');
                }
                foreach ($rows as $row) {
                    $lines[$row[0]] = (bool)$t->get('wallet/' . $row[0]);
                }
            }
            foreach ($credits as $uid => $rows) {
                $sum = 0;
                foreach ($rows as [$line, $amount, $note, $who]) {
                    if ($lines[$line]) {
                        continue;
                    }
                    $t->create('wallet/' . $line, ['id' => $line, 'user_id' => $uid, 'amount' => $amount, 'isTopUp' => true, 'note' => $note,
                        'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => $who, 'order_id' => $bookingId,
                        'serviceType' => self::FLAG, 'date' => $nowV]);
                    $sum += $amount;
                }
                if ($sum > 0) {
                    $bal = is_numeric($users[$uid]['data']['wallet_amount'] ?? null) ? (float)$users[$uid]['data']['wallet_amount'] : 0;
                    $t->update('users/' . $uid, ['wallet_amount' => round($bal + $sum, $d)]);
                }
            }
            $upd = ['updatedAt' => $nowV] + $extraFields;
            switch ($plan['action']) {
                case 'refund':
                    $upd += ['paymentStatus' => 'refunded', 'refundedAt' => $nowV, 'refundReason' => $plan['why'], 'refunded' => $money['customer']];
                    if ($money['deposit'] > 0) {
                        $upd['depositStatus'] = 'refunded';
                    }
                    break;
                case 'late_cancel':
                    $upd += ['paymentStatus' => 'settled', 'settledAt' => $nowV, 'refundReason' => 'late_cancel', 'refunded' => $money['customer'],
                        'commission' => $commission, 'commissionPercent' => $pct, 'ownerEarning' => max(0, round($money['owner'] - $commission, $d))];
                    if ($money['deposit'] > 0) {
                        $upd['depositStatus'] = 'refunded';
                    }
                    break;
                case 'settle':
                    $upd += ['paymentStatus' => 'settled', 'settledAt' => $nowV, 'commission' => $commission, 'commissionPercent' => $pct,
                        'ownerEarning' => max(0, round($money['owner'] - $commission, $d))];
                    break;
                case 'release':
                    $upd += ['depositStatus' => 'released', 'depositReleasedAt' => $nowV];
                    break;
            }
            if ($extraCommission > 0) {
                $upd['extrasCommission'] = round((float)($b['extrasCommission'] ?? 0) + $extraCommission, $d);
            }
            if ($plan['status'] !== null) {
                $upd['status'] = $plan['status'];
                if ($plan['status'] === 'completed') {
                    $upd['completedAt'] = $nowV;
                }
            }
            $t->update(self::BOOKINGS . '/' . $bookingId, $upd);
            return $plan['action'] === 'none' ? 'extras' : $plan['action'];
        });
    }

    /**
     * R11: the admin decides a damage claim: $toOwner (0 .. the deposit) goes to the owner (no commission: it is a
     * compensation), the rest of the deposit back to the customer; the booking is completed. Returns '' or an error key.
     */
    public static function decideDamage(Firestore $db, $bookingId, $toOwner, $note, $by, \DateTimeInterface $now)
    {
        self::process($db, $bookingId, $now);   // the rental itself is paid to the owner first
        return $db->transaction(function ($t) use ($bookingId, $toOwner, $note, $by) {
            $doc = $t->get(self::BOOKINGS . '/' . $bookingId);
            $b = $doc['data'] ?? null;
            if (!$b || !in_array(self::bookingState($b), ['returned', 'disputed'], true) || ($b['depositStatus'] ?? '') !== 'held' || empty($b['damage']['reported'])) {
                return 'rm_damage_not_open';
            }
            if (($b['paymentStatus'] ?? '') !== 'settled') {
                return 'rm_damage_not_settled';
            }
            $d = self::decimals((string)($b['currency'] ?? ''));
            $deposit = round((float)($b['deposit'] ?? 0), $d);
            $toOwner = round((float)$toOwner, $d);
            if ($toOwner < 0 || $toOwner > $deposit) {
                return 'rm_damage_amount_invalid';
            }
            $listing = preg_match(self::ID, (string)($b['listingId'] ?? '')) ? ($t->get(self::LISTINGS . '/' . $b['listingId'])['data'] ?? []) : [];
            $ownerUid = ($listing['ownerType'] ?? '') === 'company'
                ? (string)(($t->get(self::COMPANIES . '/' . ($listing['companyId'] ?? '_'))['data'] ?? [])['authorId'] ?? '')
                : (string)($listing['ownerId'] ?? '');
            $customerUid = (string)($b['customerId'] ?? '');
            $pay = [];
            if ($toOwner > 0) {
                $pay[] = [$ownerUid, 'damage_rental_' . $bookingId, $toOwner, self::NOTE_DAMAGE, ($listing['ownerType'] ?? '') === 'company' ? 'company' : 'driver'];
            }
            if ($deposit - $toOwner > 0) {
                $pay[] = [$customerUid, 'deposit_rental_' . $bookingId, round($deposit - $toOwner, $d), self::NOTE_DEPOSIT, 'customer'];
            }
            $users = $lines = [];
            foreach ($pay as $p) {
                if (!preg_match(self::ID, $p[0])) {
                    return 'rm_damage_user_missing';
                }
                $users[$p[0]] = $users[$p[0]] ?? $t->get('users/' . $p[0]);
                if (!$users[$p[0]]) {
                    return 'rm_damage_user_missing';
                }
                $lines[$p[1]] = (bool)$t->get('wallet/' . $p[1]);
            }
            $nowV = Value::serverTimestamp();
            $bal = [];
            foreach ($pay as [$uid, $line, $amount, $noteText, $who]) {
                if ($lines[$line]) {
                    continue;
                }
                $t->create('wallet/' . $line, ['id' => $line, 'user_id' => $uid, 'amount' => $amount, 'isTopUp' => true, 'note' => $noteText,
                    'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => $who, 'order_id' => $bookingId,
                    'serviceType' => self::FLAG, 'date' => $nowV]);
                $bal[$uid] = ($bal[$uid] ?? (is_numeric($users[$uid]['data']['wallet_amount'] ?? null) ? (float)$users[$uid]['data']['wallet_amount'] : 0)) + $amount;
            }
            foreach ($bal as $uid => $v) {
                $t->update('users/' . $uid, ['wallet_amount' => round($v, $d)]);
            }
            $damage = is_array($b['damage'] ?? null) ? $b['damage'] : [];
            $damage['decision'] = ['toOwner' => $toOwner, 'toCustomer' => round($deposit - $toOwner, $d), 'note' => mb_substr((string)$note, 0, 500), 'by' => (string)$by, 'at' => $nowV];
            $t->update(self::BOOKINGS . '/' . $bookingId, ['damage' => $damage, 'depositStatus' => 'claimed', 'status' => 'completed', 'completedAt' => $nowV, 'updatedAt' => $nowV]);
            return '';
        });
    }

    /** The admin cancels a booking before pick-up (R12: full refund, done at once by process()). Returns '' or an error key. */
    public static function adminCancel(Firestore $db, $bookingId, $reason, $by, \DateTimeInterface $now)
    {
        $ok = $db->transaction(function ($t) use ($bookingId, $reason, $by) {
            $doc = $t->get(self::BOOKINGS . '/' . $bookingId);
            if (!$doc || !in_array(self::bookingState($doc['data']), ['requested', 'accepted'], true)) {
                return false;
            }
            $nowV = Value::serverTimestamp();
            $t->update(self::BOOKINGS . '/' . $bookingId, ['status' => 'cancelled', 'cancelledBy' => 'admin', 'cancelReason' => mb_substr((string)$reason, 0, 300),
                'cancelledAt' => $nowV, 'cancelledByAdmin' => (string)$by, 'updatedAt' => $nowV]);
            return true;
        });
        if (!$ok) {
            return 'rm_cancel_not_allowed';
        }
        self::process($db, $bookingId, $now);
        return '';
    }

    /** R3: an approved listing whose insurance has ended is hidden (the owner is told). Returns the ids ($dry: would be hidden). */
    public static function hideExpired(Firestore $db, \DateTimeInterface $now, $dry = false)
    {
        $hidden = [];
        foreach ($db->query(self::LISTINGS, [['status', '==', 'approved']], [], 5000) as $r) {
            $end = self::insuranceEnd($r['data']);
            if ($end && $end >= $now) {
                continue;
            }
            if ($dry) {
                $hidden[] = $r['id'];
                continue;
            }
            $db->batch([$db->write('update', self::LISTINGS . '/' . $r['id'], ['status' => 'hidden', 'hiddenReason' => 'insurance_expired', 'hiddenBy' => 'system',
                'hiddenAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp()])]);
            $hidden[] = $r['id'];
            self::notifyOwner($db, $r['data'], 'rm_listing_hidden', ['vehicle' => self::vehicleName($r['data']), 'reason' => trans('lang.rm_insurance_expired')], $r['id']);
        }
        return $hidden;
    }

    /** Push + e-mail to a listing's owner (the driver, or the company's login). */
    public static function notifyOwner($db, array $listing, $type, array $values, $listingId)
    {
        try {
            $uid = (string)($listing['ownerType'] ?? '') === 'company'
                ? (string)(($db->get(self::COMPANIES . '/' . ($listing['companyId'] ?? '_'))['data'] ?? [])['authorId'] ?? '')
                : (string)($listing['ownerId'] ?? '');
            if (preg_match(self::ID, $uid)) {
                (new \App\Finance\Notifier($db))->send($uid, $type, $values, ['listingId' => (string)$listingId]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
