<?php

namespace App\Helpers;

use App\Finance\Value;

/**
 * Real Estate RE5, repairs and tenants' complaints (client's answers 10 Dec, D15; user 10 Dec, D26-D29; spec R11).
 *
 *   re_tickets/{rtk_{ms}_{10}}   a tenant's report on a leased property (website / app): kind repair | complaint, leaseId,
 *     propertyId, propertyTitle, tenantId, tenantName, ownerId, agencyId, sectionId, regionId, title, description, photos [url],
 *     urgency normal | urgent, status open | in_progress | solved | closed, messages [{at, by tenant|agency|owner|admin, name,
 *     text, photos}], repairId (the repair recorded for it), createdAt, updatedAt, closedAt
 *   re_repairs/{rrp_{ms}_{10}}   a repair the agency / owner records (Store panel): propertyId, propertyTitle, leaseId, ticketId,
 *     ownerId, agencyId, sectionId, regionId, currency, title, description, cost, invoice {url}, doneOn "Y-m-d",
 *     paidBy agency | owner | tenant, status:
 *       waiting_owner (paid by the agency on an owner's property: the owner approves, D29) -> approved | refused;
 *       approved -> settled (taken in full from the owner's part of the rents, D26 / D27);
 *       recorded (paid by the owner or the tenant, or on an agency's own property: only recorded, D28),
 *     remaining (approved: what is still to take), deductions [{rentId, period, amount, via spideli|outside, at}],
 *     ownerAnswer {at, note}, recordedBy, approvedAt, settledAt, createdAt, updatedAt
 *
 * D26: an approved repair is taken from the OWNER'S share of the next rent(s) paid through Spideli and paid to the agency (the
 * website's payment does it). D27: a rent paid outside takes it OUTSIDE, up to the owner's part of that rent (no money moves):
 * the admin's settleDeclared and the Store panel do it. The admin sees all of it read-only (R11), old open tickets in red.
 */
class RealEstateRepair
{
    const TICKETS = 're_tickets';
    const REPAIRS = 're_repairs';
    const TICKET_KINDS = ['repair', 'complaint'];
    const TICKET_STATUSES = ['open', 'in_progress', 'solved', 'closed'];
    const TICKET_OPEN = ['open', 'in_progress'];
    const REPAIR_STATUSES = ['waiting_owner', 'approved', 'refused', 'settled', 'recorded'];
    const PAID_BY = ['agency', 'owner', 'tenant'];

    public static function ticketState(array $t)
    {
        return in_array($t['status'] ?? '', self::TICKET_STATUSES, true) ? $t['status'] : 'open';
    }

    public static function repairState(array $r)
    {
        return in_array($r['status'] ?? '', self::REPAIR_STATUSES, true) ? $r['status'] : 'recorded';
    }

    /** An open / in progress ticket older than the region's ticketOverdueDays (shown in red). */
    public static function overdue(array $t, $days, \DateTimeInterface $now = null)
    {
        $now = $now ?: new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $at = $t['createdAt'] ?? null;
        return in_array(self::ticketState($t), self::TICKET_OPEN, true) && $at instanceof \DateTimeInterface
            && $at->getTimestamp() < $now->getTimestamp() - 86400 * max(1, (int)$days);
    }

    /** The approved repairs still to take for a rent (same property, agency and owner), the oldest approved first. */
    public static function waitingFor($db, array $rent)
    {
        $pid = (string)($rent['propertyId'] ?? '');
        if ($pid === '' || (string)($rent['ownerId'] ?? '') === '' || (string)($rent['agencyId'] ?? '') === '') {
            return [];
        }
        $out = [];
        foreach ($db->query(self::REPAIRS, [['propertyId', '==', $pid]], [], 500) as $d) {
            $r = $d['data'] + ['id' => $d['id']];
            if (self::repairState($r) === 'approved' && (float)($r['remaining'] ?? 0) > 0
                && (string)($r['agencyId'] ?? '') === (string)$rent['agencyId'] && (string)($r['ownerId'] ?? '') === (string)$rent['ownerId']) {
                $out[] = $r;
            }
        }
        usort($out, function ($a, $b) {
            $ta = ($a['approvedAt'] ?? null) instanceof \DateTimeInterface ? $a['approvedAt']->getTimestamp() : 0;
            $tb = ($b['approvedAt'] ?? null) instanceof \DateTimeInterface ? $b['approvedAt']->getTimestamp() : 0;
            return $ta <=> $tb ?: strcmp($a['id'], $b['id']);
        });
        return $out;
    }

    /** D26 / D27: what to take from $base (the owner's part), oldest first: [[repair, amount], ...]. */
    public static function plan(array $repairs, $base, $currency)
    {
        $left = max(0.0, (float)$base);
        $out = [];
        foreach ($repairs as $r) {
            if ($left <= 0) {
                break;
            }
            $take = RealEstateRent::round(min((float)($r['remaining'] ?? 0), $left), $currency);
            if ($take > 0) {
                $out[] = [$r, $take];
                $left = RealEstateRent::round($left - $take, $currency);
            }
        }
        return $out;
    }

    /** The repair's new fields after taking $amount from a rent ($via spideli | outside). */
    public static function taken(array $repair, array $rent, $amount, $via, \DateTimeInterface $at)
    {
        $remaining = RealEstateRent::round(max(0.0, (float)($repair['remaining'] ?? 0) - (float)$amount), $rent['currency'] ?? '');
        $d = is_array($repair['deductions'] ?? null) ? array_values($repair['deductions']) : [];
        $d[] = ['rentId' => (string)($rent['id'] ?? ''), 'period' => (string)($rent['period'] ?? ''), 'amount' => RealEstate::num($amount), 'via' => $via, 'at' => $at];
        return ['remaining' => RealEstate::num($remaining), 'deductions' => $d, 'status' => $remaining > 0 ? 'approved' : 'settled']
            + ($remaining > 0 ? [] : ['settledAt' => $at]);
    }

    /**
     * D27: the owner's part of a rent paid outside: the amount less Spideli's commission (owed by the manager) and the agency's
     * fee (the running mandate's feePercent).
     */
    public static function ownerPartOutside(array $rent, $commission, array $mandate = null)
    {
        $amount = (float)($rent['amount'] ?? 0);
        $fee = 0.0;
        if ($mandate && in_array($mandate['status'] ?? '', ['active', 'ending'], true) && is_numeric($mandate['feePercent'] ?? null)
            && (string)($mandate['agencyId'] ?? '') === (string)($rent['agencyId'] ?? '')) {
            $fee = RealEstateRent::round($amount * (float)$mandate['feePercent'] / 100, $rent['currency'] ?? '');
        }
        return RealEstateRent::round(max(0.0, $amount - (float)$commission - $fee), $rent['currency'] ?? '');
    }

    /**
     * D27, inside a transaction ($t: reads first): the approved repairs a rent paid outside takes, up to the owner's part.
     * Returns [rent fields (repairs [{repairId, title, amount, via}]), [[repair path, fields], ...]] for the caller to write.
     */
    public static function outside($db, $t, array $rent, $commission, \DateTimeInterface $now)
    {
        $waiting = self::waitingFor($db, $rent);
        if (!$waiting) {
            return [[], []];
        }
        $lease = preg_match(RealEstate::ID, (string)($rent['leaseId'] ?? '')) ? $t->get(RealEstateRent::LEASES . '/' . $rent['leaseId']) : null;
        $mid = (string)($lease['data']['mandateId'] ?? '');
        $mandate = preg_match(RealEstate::ID, $mid) ? $t->get('re_mandates/' . $mid) : null;
        $fresh = [];
        foreach ($waiting as $r) {
            $d = $t->get(self::REPAIRS . '/' . $r['id']);
            if ($d && self::repairState($d['data']) === 'approved' && (float)($d['data']['remaining'] ?? 0) > 0) {
                $fresh[] = $d['data'] + ['id' => $r['id']];
            }
        }
        $list = $writes = [];
        foreach (self::plan($fresh, self::ownerPartOutside($rent, $commission, $mandate['data'] ?? null), $rent['currency'] ?? '') as [$r, $amount]) {
            $list[] = ['repairId' => $r['id'], 'title' => (string)($r['title'] ?? ''), 'amount' => RealEstate::num($amount), 'via' => 'outside'];
            $writes[] = [self::REPAIRS . '/' . $r['id'], self::taken($r, $rent, $amount, 'outside', $now) + ['updatedAt' => Value::serverTimestamp()]];
        }
        return [$list ? ['repairs' => $list] : [], $writes];
    }
}
