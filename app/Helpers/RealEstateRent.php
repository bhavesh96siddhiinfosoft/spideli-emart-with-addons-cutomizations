<?php

namespace App\Helpers;

use App\Finance\Notifier;
use App\Finance\Value;

/**
 * Real Estate RE5 (client's answers 10 Dec, D11 / D12; user 10 Dec, D21-D24; spec R8 / R9): leases and the monthly rent.
 *
 *   re_leases/{rel_{ms}_{10}}
 *     id, propertyId, propertyTitle, ownerId ('' for an agency's own property), agencyId ('' when the owner manages),
 *     mandateId, managedBy (owner|agency), tenantId (users/{uid}), tenantName, sectionId, regionId, currency,
 *     rent, charges (monthly, the tenant pays rent + charges), deposit (RECORDED ONLY, D22), dueDay (1-28),
 *     startDate, endDate|null, status pending (waiting for the tenant) | active | refused | ended | cancelled,
 *     createdBy, acceptedAt, endedAt, endedBy, endReason, createdAt, updatedAt
 *   re_rents/{leaseId}_{yyyy-mm}
 *     id, leaseId, propertyId, propertyTitle, ownerId, agencyId, tenantId, sectionId, regionId, period, amount, currency,
 *     dueDate, status due | late | declared (the tenant says paid outside, waiting for the manager, D23) | paid,
 *     paidVia spideli|outside, paidAt, paymentMethod, paymentReference,
 *     split {commission, agencyShare, ownerShare, rate} (paid through Spideli: split AT ONCE, D21),
 *     paid outside: commissionOwed, commissionRate, commissionOwedBy agency|owner, commissionOwedById,
 *     commissionStatus owed|received|none, commissionReceivedAt / By (D25: owed by the manager),
 *     proof {url}, declaredAt, declaredBy, confirmedBy, rejectReason, remindedAt, lateAt, createdAt, updatedAt
 *
 * The daily job (realestate:rents) creates each month's rent of every active lease, sends the reminder N days before the due
 * date and the late notice M days after (re_settings rentReminderDays / rentLateDays; push + e-mail through the Notifier and
 * the App Notification templates, D24), and marks the unpaid rent "late". The tenant pays on the website (wallet or the
 * region's gateways); the agency / owner records rents paid outside in the Store panel.
 */
class RealEstateRent
{
    const LEASES = 're_leases';
    const RENTS = 're_rents';
    const LEASE_STATUSES = ['pending', 'active', 'refused', 'ended', 'cancelled'];
    const RENT_STATUSES = ['due', 'late', 'declared', 'paid'];
    const UNPAID = ['due', 'late'];

    public static function leaseState(array $l)
    {
        return in_array($l['status'] ?? '', self::LEASE_STATUSES, true) ? $l['status'] : 'pending';
    }

    public static function rentState(array $r)
    {
        return in_array($r['status'] ?? '', self::RENT_STATUSES, true) ? $r['status'] : 'due';
    }

    /** The due day of a lease, 1-28 (so every month has it). */
    public static function dueDay(array $l)
    {
        return is_numeric($l['dueDay'] ?? null) ? max(1, min(28, (int)$l['dueDay'])) : 1;
    }

    /** The due date of a period "Y-m" (midnight, the panel's time zone, as a UTC instant). */
    public static function dueDate($period, $day)
    {
        $tz = new \DateTimeZone(config('app.timezone'));
        return \DateTimeImmutable::createFromFormat('!Y-m-d', $period . '-' . sprintf('%02d', $day), $tz)->setTimezone(new \DateTimeZone('UTC'));
    }

    /** A due date as the tenant reads it: the day only, the panel's time zone ("05 Feb 2027"). */
    public static function dueText($due)
    {
        return $due instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($due)->setTimezone(new \DateTimeZone(config('app.timezone')))->format('d M Y') : '';
    }

    /**
     * The periods a lease has rents for, up to the one due within $reminderDays of $now: from the first due date on or after
     * the start, to the end date. ["2027-01" => dueDate, ...]
     */
    public static function periods(array $l, \DateTimeInterface $now, $reminderDays)
    {
        $start = $l['startDate'] ?? null;
        if (!$start instanceof \DateTimeInterface) {
            return [];
        }
        $tz = new \DateTimeZone(config('app.timezone'));
        $day = self::dueDay($l);
        $horizon = \DateTimeImmutable::createFromInterface($now)->modify('+' . max(0, (int)$reminderDays) . ' days')->getTimestamp();
        $end = ($l['endDate'] ?? null) instanceof \DateTimeInterface ? $l['endDate']->getTimestamp() : null;
        $m = \DateTimeImmutable::createFromInterface($start)->setTimezone($tz)->modify('first day of this month')->setTime(0, 0);
        $out = [];
        for ($i = 0; $i < 240; $i++, $m = $m->modify('+1 month')) {
            $period = $m->format('Y-m');
            $due = self::dueDate($period, $day);
            if ($due->getTimestamp() < \DateTimeImmutable::createFromInterface($start)->setTimezone($tz)->setTime(0, 0)->getTimestamp()) {
                continue;   // the start is after this month's due day: the first rent is next month's
            }
            if ($due->getTimestamp() > $horizon || ($end !== null && $due->getTimestamp() > $end)) {
                break;
            }
            $out[$period] = $due;
        }
        return $out;
    }

    /**
     * D21: a rent paid through Spideli is split at once: Spideli's commission (D5: the agency's own rate when set, else the Real
     * Estate section's), the agency's management fee (% of the rent, when an agency manages an owner's property), the rest to
     * the owner; an agency's own property (no owner): the rest to the agency. [commission, agencyShare, ownerShare].
     */
    public static function split($amount, array $rate, $feePercent, $hasOwner, $hasAgency, $currency)
    {
        $amount = max(0.0, (float)$amount);
        $commission = RealEstate::commissionOn($rate, $amount, $currency);
        $commission = min($commission, $amount);
        $fee = $hasOwner && $hasAgency && is_numeric($feePercent) ? self::round($amount * (float)$feePercent / 100, $currency) : 0.0;
        $fee = min($fee, $amount - $commission);
        $rest = self::round($amount - $commission - $fee, $currency);
        return $hasOwner ? [$commission, $fee, $rest] : [$commission, $rest, 0.0];
    }

    public static function round($v, $currency)
    {
        return round((float)$v, in_array(strtoupper((string)$currency), ['XAF', 'XOF', 'GNF', 'RWF'], true) ? 0 : 2);
    }

    /**
     * The daily job. Creates the missing rents of the active leases, sends the reminders and the late notices, marks the late
     * rents. Returns [created, reminded, late]. $notifier = null: no notification (tests, dry runs).
     */
    public static function run($db, \DateTimeInterface $now, Notifier $notifier = null)
    {
        $created = $reminded = $late = 0;
        $settings = [];
        $cfg = function ($regionId) use ($db, &$settings) {
            return $settings[$regionId] ?? ($settings[$regionId] = RealEstate::settings($db, $regionId));
        };
        foreach ($db->query(self::LEASES, [['status', '==', 'active']], [], 5000) as $doc) {
            $l = $doc['data'] + ['id' => $doc['id']];
            $s = $cfg((string)($l['regionId'] ?? ''));
            $have = [];
            foreach ($db->query(self::RENTS, [['leaseId', '==', $l['id']]], [], 1000) as $r) {
                $have[(string)($r['data']['period'] ?? '')] = true;
            }
            $writes = [];
            foreach (self::periods($l, $now, $s['rentReminderDays']) as $period => $due) {
                if (isset($have[$period])) {
                    continue;
                }
                $id = $l['id'] . '_' . $period;
                $writes[] = $db->write('create', self::RENTS . '/' . $id, [
                    'id' => $id, 'leaseId' => $l['id'], 'propertyId' => (string)($l['propertyId'] ?? ''), 'propertyTitle' => (string)($l['propertyTitle'] ?? ''),
                    'ownerId' => (string)($l['ownerId'] ?? ''), 'agencyId' => (string)($l['agencyId'] ?? ''), 'tenantId' => (string)($l['tenantId'] ?? ''),
                    'sectionId' => (string)($l['sectionId'] ?? ''), 'regionId' => (string)($l['regionId'] ?? ''), 'period' => $period,
                    'amount' => RealEstate::num(self::round((float)($l['rent'] ?? 0) + (float)($l['charges'] ?? 0), $l['currency'] ?? '')),
                    'currency' => (string)($l['currency'] ?? ''), 'dueDate' => $due, 'status' => 'due',
                    'createdAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp(),
                ]);
            }
            if ($writes) {
                $db->batch($writes);
                $created += count($writes);
            }
        }
        // reminders and late notices on the unpaid rents
        foreach ([self::rentsWith($db, 'due'), self::rentsWith($db, 'late')] as $rows) {
            foreach ($rows as $r) {
                $s = $cfg((string)($r['regionId'] ?? ''));
                $due = $r['dueDate'] ?? null;
                if (!$due instanceof \DateTimeInterface) {
                    continue;
                }
                $t = $now->getTimestamp();
                $vals = ['amount' => RealEstate::amount($r['amount'] ?? 0, $r['currency'] ?? ''), 'dueDate' => self::dueText($due), 'property' => (string)($r['propertyTitle'] ?? '')];
                if (self::rentState($r) === 'due' && empty($r['remindedAt']) && $t >= $due->getTimestamp() - $s['rentReminderDays'] * 86400) {
                    $db->batch([$db->write('update', self::RENTS . '/' . $r['id'], ['remindedAt' => Value::serverTimestamp()])]);
                    if ($notifier && !empty($r['tenantId'])) {
                        $notifier->send($r['tenantId'], 're_rent_reminder', $vals, ['rentId' => $r['id'], 'leaseId' => (string)($r['leaseId'] ?? '')]);
                    }
                    $reminded++;
                }
                if (self::rentState($r) === 'due' && $t >= $due->getTimestamp() + $s['rentLateDays'] * 86400) {
                    $db->batch([$db->write('update', self::RENTS . '/' . $r['id'], ['status' => 'late', 'lateAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp()])]);
                    if ($notifier && !empty($r['tenantId'])) {
                        $notifier->send($r['tenantId'], 're_rent_late', $vals + ['days' => (string)$s['rentLateDays']], ['rentId' => $r['id'], 'leaseId' => (string)($r['leaseId'] ?? '')]);
                    }
                    $late++;
                }
            }
        }
        return [$created, $reminded, $late];
    }

    private static function rentsWith($db, $status)
    {
        $out = [];
        foreach ($db->query(self::RENTS, [['status', '==', $status]], [], 5000) as $r) {
            $out[] = $r['data'] + ['id' => $r['id']];
        }
        return $out;
    }

    /** The admin ends an active or pending lease (no more rents are made; the unpaid ones stay; the property is listed again). */
    public static function endLease($db, $id, $reason, $by)
    {
        return $db->transaction(function ($t) use ($id, $reason, $by) {
            $doc = $t->get(self::LEASES . '/' . $id);
            if (!$doc || !in_array(self::leaseState($doc['data']), ['pending', 'active'], true)) {
                return false;
            }
            // a property marked rented by this lease is listed again (as the Store panel's close(); all reads before the writes)
            $pid = (string)($doc['data']['propertyId'] ?? '');
            $p = preg_match(RealEstate::ID, $pid) ? $t->get('re_properties/' . $pid) : null;
            $t->update(self::LEASES . '/' . $id, ['status' => self::leaseState($doc['data']) === 'pending' ? 'cancelled' : 'ended',
                'endedAt' => Value::serverTimestamp(), 'endedBy' => (string)$by, 'endReason' => mb_substr((string)$reason, 0, 300), 'updatedAt' => Value::serverTimestamp()]);
            if ($p && ($p['data']['status'] ?? '') === 'rented' && (string)($p['data']['leaseId'] ?? '') === (string)$id) {
                $t->update('re_properties/' . $pid, ['status' => 'published', 'leaseId' => '', 'updatedAt' => Value::serverTimestamp()]);
            }
            return true;
        });
    }

    /**
     * D23: a rent the tenant declared paid outside (with a proof) is confirmed (paid, outside; Spideli's commission recorded as
     * owed by the manager, D25) or rejected (back to due / late, with the reason). The manager does it in the Store panel; the
     * admin can too.
     */
    public static function settleDeclared($db, $rentId, $confirm, $reason, $by, \DateTimeInterface $now = null)
    {
        $now = $now ?: new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        return $db->transaction(function ($t) use ($db, $rentId, $confirm, $reason, $by, $now) {
            $doc = $t->get(self::RENTS . '/' . $rentId);
            if (!$doc || self::rentState($doc['data']) !== 'declared') {
                return false;
            }
            if ($confirm) {
                $owed = self::owed($db, $doc['data']);
                // D27: approved repairs are taken from the owner's part of this rent, outside (all reads before the writes)
                [$repairFields, $repairWrites] = RealEstateRepair::outside($db, $t, $doc['data'] + ['id' => $rentId], $owed['commissionOwed'], $now);
                $t->update(self::RENTS . '/' . $rentId, ['status' => 'paid', 'paidVia' => 'outside', 'paidAt' => $doc['data']['declaredAt'] ?? $now,
                    'confirmedBy' => (string)$by, 'updatedAt' => Value::serverTimestamp()] + $owed + $repairFields);
                foreach ($repairWrites as [$path, $fields]) {
                    $t->update($path, $fields);
                }
            } else {
                $due = $doc['data']['dueDate'] ?? null;
                $s = RealEstate::settings($db, (string)($doc['data']['regionId'] ?? ''));
                $back = $due instanceof \DateTimeInterface && $now->getTimestamp() >= $due->getTimestamp() + $s['rentLateDays'] * 86400 ? 'late' : 'due';
                $t->update(self::RENTS . '/' . $rentId, ['status' => $back, 'rejectReason' => mb_substr((string)$reason, 0, 300), 'confirmedBy' => (string)$by,
                    'updatedAt' => Value::serverTimestamp()]);
            }
            return true;
        });
    }

    /**
     * D25 (user, 10 Dec): on a rent paid OUTSIDE Spideli no money moves in Spideli, so Spideli's commission (D5: the agency's
     * own rate, else the Real Estate section's) is recorded on the rent as OWED BY THE MANAGER: the agency when one manages
     * the property (or owns it), else the owner. The admin marks it received (receiveCommission). Fields merged into the rent.
     */
    public static function owed($db, array $rent)
    {
        $agencyId = (string)($rent['agencyId'] ?? '');
        $agency = $agencyId !== '' ? $db->get('re_agencies/' . $agencyId) : null;
        $section = !empty($rent['sectionId']) ? $db->get('sections/' . $rent['sectionId']) : null;
        $rate = RealEstate::commissionRate($agency['data'] ?? null, $section['data'] ?? null);
        $c = RealEstate::commissionOn($rate, $rent['amount'] ?? 0, $rent['currency'] ?? '');
        return ['commissionOwed' => RealEstate::num($c), 'commissionRate' => ['type' => $rate['type'], 'commission' => $rate['commission']],
            'commissionOwedBy' => $agencyId !== '' ? 'agency' : 'owner', 'commissionOwedById' => $agencyId !== '' ? $agencyId : (string)($rent['ownerId'] ?? ''),
            'commissionStatus' => $c > 0 ? 'owed' : 'none'];
    }

    /** D25: the admin marks the commission owed on a rent paid outside as received from the manager. */
    public static function receiveCommission($db, $rentId, $by)
    {
        return $db->transaction(function ($t) use ($rentId, $by) {
            $doc = $t->get(self::RENTS . '/' . $rentId);
            if (!$doc || ($doc['data']['commissionStatus'] ?? '') !== 'owed') {
                return false;
            }
            $t->update(self::RENTS . '/' . $rentId, ['commissionStatus' => 'received', 'commissionReceivedAt' => Value::serverTimestamp(),
                'commissionReceivedBy' => (string)$by, 'updatedAt' => Value::serverTimestamp()]);
            return true;
        });
    }
}
