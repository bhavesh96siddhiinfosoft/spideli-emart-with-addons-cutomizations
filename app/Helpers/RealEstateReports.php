<?php

namespace App\Helpers;

/**
 * Real Estate RE9 reports (client's answers 10 Dec, D16 / D17; user 10 Dec, D30-D32; spec R10), built from the records each
 * time (D32): a month = the calendar month in UTC, and its rents are the ones PAID in it (by paidAt, D31); unpaid / late ones
 * are listed apart. Shown with a Print / PDF button and CSV (D30).
 *
 * A paid rent's parts (rentLine): the amount; Spideli's commission (paid through Spideli: split.commission; outside:
 * commissionOwed, owed by the manager); the agency's fee on an owner's property (split.agencyShare; outside: the mandate's
 * feePercent of the amount); the repairs taken (repairs[]); what is left for the owner (split.ownerShare; outside: amount -
 * commission - fee - repairs, settled between the agency and the owner, or kept by an owner who manages).
 * The Store panel's App\Services\RealEstateStatement follows the same rules.
 */
class RealEstateReports
{
    /** [Y-m, from, to] of a month in UTC (the current month when $ym is not valid). */
    public static function month($ym)
    {
        $utc = new \DateTimeZone('UTC');
        $d = is_string($ym) && preg_match('/^\d{4}-\d{2}$/', $ym) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $ym . '-01', $utc) : false;
        if (!$d) {
            $d = (new \DateTimeImmutable('now', $utc))->modify('first day of this month')->setTime(0, 0);
        }
        return [$d->format('Y-m'), $d, $d->modify('+1 month')];
    }

    /** The last $n months, newest first: ['2026-12', '2026-11', ...]. */
    public static function months($n = 24)
    {
        [, $m] = self::month(null);
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $out[] = $m->modify('-' . $i . ' months')->format('Y-m');
        }
        return $out;
    }

    public static function inRange($at, \DateTimeInterface $from, \DateTimeInterface $to)
    {
        return $at instanceof \DateTimeInterface && $at->getTimestamp() >= $from->getTimestamp() && $at->getTimestamp() < $to->getTimestamp();
    }

    private static function rows($db, $collection, array $where, $limit = 5000)
    {
        $out = [];
        foreach ($db->query($collection, $where, [], $limit) as $d) {
            $out[$d['id']] = $d['data'] + ['id' => $d['id']];
        }
        return $out;
    }

    /** The parts of one paid rent (see the class comment). $feePercent: the lease's mandate fee, for a rent paid outside. */
    public static function rentLine(array $r, $feePercent = null)
    {
        $cur = (string)($r['currency'] ?? '');
        $amount = (float)($r['amount'] ?? 0);
        $repairs = 0.0;
        foreach ((array)($r['repairs'] ?? []) as $x) {
            $repairs += (float)($x['amount'] ?? 0);
        }
        $hasOwner = (string)($r['ownerId'] ?? '') !== '';
        $hasAgency = (string)($r['agencyId'] ?? '') !== '';
        if (($r['paidVia'] ?? '') === 'spideli' && is_array($r['split'] ?? null)) {
            $s = $r['split'];
            $commission = (float)($s['commission'] ?? 0);
            $fee = $hasOwner ? (float)($s['agencyShare'] ?? 0) : 0.0;
            $net = $hasOwner ? (float)($s['ownerShare'] ?? 0) : (float)($s['agencyShare'] ?? 0);
            $via = 'spideli';
        } else {
            $commission = (float)($r['commissionOwed'] ?? 0);
            $fee = $hasOwner && $hasAgency && is_numeric($feePercent) ? RealEstateRent::round($amount * (float)$feePercent / 100, $cur) : 0.0;
            $net = max(0.0, $amount - $commission - $fee - $repairs);
            $via = 'outside';
        }
        return ['rentId' => (string)($r['id'] ?? ''), 'period' => (string)($r['period'] ?? ''), 'paidAt' => $r['paidAt'] ?? null, 'via' => $via, 'currency' => $cur,
            'propertyId' => (string)($r['propertyId'] ?? ''), 'propertyTitle' => (string)($r['propertyTitle'] ?? ''), 'leaseId' => (string)($r['leaseId'] ?? ''),
            'amount' => RealEstateRent::round($amount, $cur), 'commission' => RealEstateRent::round($commission, $cur), 'fee' => RealEstateRent::round($fee, $cur),
            'repairs' => RealEstateRent::round($repairs, $cur), 'net' => RealEstateRent::round($net, $cur)];
    }

    /** Sums of the money columns of some lines, per currency: [cur => [amount, commission, fee, repairs, net, count]]. */
    public static function totals(array $lines)
    {
        $t = [];
        foreach ($lines as $l) {
            $c = $l['currency'];
            $t[$c] = $t[$c] ?? ['amount' => 0.0, 'commission' => 0.0, 'fee' => 0.0, 'repairs' => 0.0, 'net' => 0.0, 'count' => 0];
            foreach (['amount', 'commission', 'fee', 'repairs', 'net'] as $k) {
                $t[$c][$k] = RealEstateRent::round($t[$c][$k] + $l[$k], $c);
            }
            $t[$c]['count']++;
        }
        return $t;
    }

    /** The fee % of each lease's mandate: [leaseId => feePercent|null]. */
    private static function fees($db, array $leases)
    {
        $mids = [];
        foreach ($leases as $l) {
            if (preg_match(RealEstate::ID, (string)($l['mandateId'] ?? ''))) {
                $mids[$l['mandateId']] = true;
            }
        }
        $m = [];
        foreach ($mids ? $db->getMany(array_map(function ($x) { return 're_mandates/' . $x; }, array_keys($mids))) : [] as $doc) {
            if ($doc) {
                $m[$doc['id']] = $doc['data']['feePercent'] ?? null;
            }
        }
        $out = [];
        foreach ($leases as $id => $l) {
            $out[$id] = $m[(string)($l['mandateId'] ?? '')] ?? null;
        }
        return $out;
    }

    /**
     * D16: an owner's monthly statement, per property and in total: the rents paid in the month with their parts, the rents
     * still unpaid (for months up to this one), the repairs the owner paid that month (recorded, D28).
     */
    public static function ownerStatement($db, $ownerId, $ym)
    {
        [$ym, $from, $to] = self::month($ym);
        $rents = self::rows($db, 're_rents', [['ownerId', '==', (string)$ownerId]]);
        $fees = self::fees($db, self::rows($db, 're_leases', [['ownerId', '==', (string)$ownerId]]));
        $lines = $unpaid = [];
        foreach ($rents as $r) {
            if (($r['status'] ?? '') === 'paid' && self::inRange($r['paidAt'] ?? null, $from, $to)) {
                $lines[] = self::rentLine($r, $fees[(string)($r['leaseId'] ?? '')] ?? null);
            } elseif (in_array($r['status'] ?? 'due', ['due', 'late', 'declared'], true) && (string)($r['period'] ?? '') <= $ym) {
                $unpaid[] = $r;
            }
        }
        usort($lines, function ($a, $b) { return strcmp($a['propertyTitle'] . $a['period'], $b['propertyTitle'] . $b['period']); });
        usort($unpaid, function ($a, $b) { return strcmp((string)($a['period'] ?? ''), (string)($b['period'] ?? '')); });
        $props = [];
        foreach ($lines as $l) {
            $props[$l['propertyId']]['title'] = $l['propertyTitle'];
            $props[$l['propertyId']]['lines'][] = $l;
        }
        foreach ($props as &$p) {
            $p['totals'] = self::totals($p['lines']);
        }
        unset($p);
        $paidRepairs = array_values(array_filter(self::rows($db, 're_repairs', [['ownerId', '==', (string)$ownerId]]), function ($x) use ($ym) {
            return ($x['paidBy'] ?? '') === 'owner' && substr((string)($x['doneOn'] ?? ''), 0, 7) === $ym;
        }));
        return ['month' => $ym, 'properties' => $props, 'totals' => self::totals($lines), 'lines' => $lines, 'unpaid' => $unpaid, 'ownerRepairs' => $paidRepairs];
    }

    /**
     * D17: an agency's month: the rents of the properties it manages paid in the month (its fees, Spideli's commission, the
     * repairs repaid), what it owes Spideli (rents paid outside), the estimates it answered, its properties and occupancy.
     */
    public static function agencySummary($db, $agencyId, $ym)
    {
        [$ym, $from, $to] = self::month($ym);
        $rents = self::rows($db, 're_rents', [['agencyId', '==', (string)$agencyId]]);
        $leases = self::rows($db, 're_leases', [['agencyId', '==', (string)$agencyId]]);
        $fees = self::fees($db, $leases);
        $lines = [];
        $owed = $unpaid = [];
        foreach ($rents as $r) {
            if (($r['status'] ?? '') === 'paid' && self::inRange($r['paidAt'] ?? null, $from, $to)) {
                $lines[] = self::rentLine($r, $fees[(string)($r['leaseId'] ?? '')] ?? null);
            }
            if (($r['commissionStatus'] ?? '') === 'owed') {
                $c = (string)($r['currency'] ?? '');
                $owed[$c] = RealEstateRent::round(($owed[$c] ?? 0) + (float)($r['commissionOwed'] ?? 0), $c);
            }
            if (in_array($r['status'] ?? 'due', ['due', 'late'], true)) {
                $unpaid[] = $r;
            }
        }
        $estimates = array_values(array_filter(self::rows($db, 're_requests', [['agencyId', '==', (string)$agencyId]]), function ($q) use ($from, $to) {
            return ($q['kind'] ?? '') === 'estimate' && ($q['status'] ?? '') === 'done' && self::inRange($q['answeredAt'] ?? null, $from, $to);
        }));
        $props = self::rows($db, 're_properties', [['agencyId', '==', (string)$agencyId]]);
        $active = count(array_filter($leases, function ($l) { return ($l['status'] ?? '') === 'active'; }));
        return ['month' => $ym, 'lines' => $lines, 'totals' => self::totals($lines), 'owed' => $owed, 'unpaid' => $unpaid, 'estimates' => $estimates,
            'properties' => count($props), 'rented' => $active, 'leases' => count($leases)];
    }

    /** D17: a tenant's month: the rents they paid in it, the ones still unpaid, their leases. */
    public static function tenantSummary($db, $tenantId, $ym)
    {
        [$ym, $from, $to] = self::month($ym);
        $paid = $unpaid = [];
        foreach (self::rows($db, 're_rents', [['tenantId', '==', (string)$tenantId]]) as $r) {
            if (($r['status'] ?? '') === 'paid' && self::inRange($r['paidAt'] ?? null, $from, $to)) {
                $paid[] = $r;
            } elseif (in_array($r['status'] ?? 'due', ['due', 'late', 'declared'], true) && (string)($r['period'] ?? '') <= $ym) {
                $unpaid[] = $r;
            }
        }
        $sum = [];
        foreach ($paid as $r) {
            $c = (string)($r['currency'] ?? '');
            $sum[$c] = RealEstateRent::round(($sum[$c] ?? 0) + (float)($r['amount'] ?? 0), $c);
        }
        return ['month' => $ym, 'paid' => $paid, 'paidTotal' => $sum, 'unpaid' => $unpaid, 'leases' => self::rows($db, 're_leases', [['tenantId', '==', (string)$tenantId]])];
    }

    /**
     * R10.3: the region's figures for a period of months, as tables [key => [title, columns, rows]] (shown and exported to CSV).
     * $visible(doc) says whether a document is in the admin's section / regions / the chosen region.
     */
    public static function region($db, callable $visible, $fromYm, $toYm)
    {
        [, $from] = self::month($fromYm);
        [, , $to] = self::month($toYm);
        if ($to <= $from) {
            [, , $to] = self::month($fromYm);
        }
        $T = function ($k) { return trans('lang.' . $k); };
        $out = [];
        // listings by type and status (now)
        $types = [];
        foreach ($db->query('re_property_types', [], [], 500) as $t) {
            $types[$t['id']] = RealEstate::typeName($t['data']) ?: $t['id'];
        }
        $grid = [];
        foreach ($db->query('re_properties', [], [], 10000) as $d) {
            if ($visible($d['data'])) {
                $type = $types[(string)($d['data']['typeId'] ?? '')] ?? '-';
                $st = (string)($d['data']['status'] ?? 'draft');
                $grid[$type][$st] = ($grid[$type][$st] ?? 0) + 1;
            }
        }
        $sts = RealEstate::PROPERTY_STATUSES;
        $rows = [];
        foreach ($grid as $type => $c) {
            $rows[] = array_merge([$type], array_map(function ($s) use ($c) { return $c[$s] ?? 0; }, $sts), [array_sum($c)]);
        }
        $out['listings'] = ['title' => $T('re_rep_listings'), 'columns' => array_merge([$T('re_type')], array_map(function ($s) use ($T) { return $T('re_status_' . $s); }, $sts), [$T('re_rep_total')]), 'rows' => $rows];
        // requests created in the period
        $req = [];
        foreach ($db->query('re_requests', [], [], 20000) as $d) {
            if ($visible($d['data']) && self::inRange($d['data']['createdAt'] ?? null, $from, $to)) {
                $k = (string)($d['data']['kind'] ?? 'visit');
                $s = (string)($d['data']['status'] ?? 'new');
                $req[$k][$s] = ($req[$k][$s] ?? 0) + 1;
            }
        }
        $reqSt = ['new', 'in_progress', 'visit_planned', 'done', 'refused', 'cancelled', 'expired'];
        $out['requests'] = ['title' => $T('re_rep_requests'), 'columns' => array_merge([$T('re_rep_kind')], array_map(function ($s) use ($T) { return $T('re_rep_req_' . $s); }, $reqSt), [$T('re_rep_total')]),
            'rows' => array_map(function ($k) use ($req, $reqSt, $T) { return array_merge([$T('re_rep_kind_' . $k)], array_map(function ($s) use ($req, $k) { return $req[$k][$s] ?? 0; }, $reqSt), [array_sum($req[$k])]); }, array_keys($req))];
        // leases
        $lNew = $lEnded = $lActive = 0;
        $leaseDocs = [];
        foreach ($db->query('re_leases', [], [], 20000) as $d) {
            if (!$visible($d['data'])) {
                continue;
            }
            $leaseDocs[$d['id']] = $d['data'];
            $lNew += self::inRange($d['data']['createdAt'] ?? null, $from, $to) ? 1 : 0;
            $lEnded += self::inRange($d['data']['endedAt'] ?? null, $from, $to) && ($d['data']['status'] ?? '') === 'ended' ? 1 : 0;
            $lActive += ($d['data']['status'] ?? '') === 'active' ? 1 : 0;
        }
        $out['rentals'] = ['title' => $T('re_rep_rentals'), 'columns' => [$T('re_rep_new_leases'), $T('re_rep_ended_leases'), $T('re_rep_active_leases')], 'rows' => [[$lNew, $lEnded, $lActive]]];
        // rents paid in the period, per currency and way (an outside rent's agency fee from its lease's mandate, as the statements)
        $fees = self::fees($db, $leaseDocs);
        $lines = $owedNow = [];
        $late = [];
        foreach ($db->query('re_rents', [], [], 50000) as $d) {
            $r = $d['data'] + ['id' => $d['id']];
            if (!$visible($r)) {
                continue;
            }
            if (($r['status'] ?? '') === 'paid' && self::inRange($r['paidAt'] ?? null, $from, $to)) {
                $lines[] = self::rentLine($r, $fees[(string)($r['leaseId'] ?? '')] ?? null);
            }
            $c = (string)($r['currency'] ?? '');
            if (($r['commissionStatus'] ?? '') === 'owed') {
                $owedNow[$c] = RealEstateRent::round(($owedNow[$c] ?? 0) + (float)($r['commissionOwed'] ?? 0), $c);
            }
            if (($r['status'] ?? '') === 'late') {
                $late[$c]['n'] = ($late[$c]['n'] ?? 0) + 1;
                $late[$c]['sum'] = RealEstateRent::round(($late[$c]['sum'] ?? 0) + (float)($r['amount'] ?? 0), $c);
            }
        }
        $rows = [];
        foreach (['spideli', 'outside'] as $via) {
            foreach (self::totals(array_filter($lines, function ($l) use ($via) { return $l['via'] === $via; })) as $c => $t) {
                $rows[] = [$T('re_rep_via_' . $via), $c, $t['count'], $t['amount'], $t['commission'], $t['fee'], $t['repairs'], $t['net']];
            }
        }
        $out['rents'] = ['title' => $T('re_rep_rents'), 'columns' => [$T('re_rep_how'), $T('re_rep_currency'), $T('re_rep_count'), $T('re_rep_amount'), $T('re_rep_commission'), $T('re_rep_fees'), $T('re_rep_repairs'), $T('re_rep_net')], 'rows' => $rows];
        $cs = array_unique(array_merge(array_keys($owedNow), array_keys($late)));
        $out['open'] = ['title' => $T('re_rep_open'), 'columns' => [$T('re_rep_currency'), $T('re_rep_owed_now'), $T('re_rep_late_count'), $T('re_rep_late_amount')],
            'rows' => array_map(function ($c) use ($owedNow, $late) { return [$c, $owedNow[$c] ?? 0, $late[$c]['n'] ?? 0, $late[$c]['sum'] ?? 0]; }, array_values($cs))];
        // paid estimates in the period
        $est = [];
        foreach ($db->query('re_requests', [['kind', '==', 'estimate']], [], 20000) as $d) {
            $q = $d['data'];
            if ($visible($q) && self::inRange($q['paidAt'] ?? null, $from, $to)) {
                $c = (string)($q['currency'] ?? '');
                $est[$c] = $est[$c] ?? [0, 0.0, 0.0];
                $est[$c][0]++;
                $est[$c][1] = RealEstateRent::round($est[$c][1] + (float)($q['price'] ?? 0), $c);
                $est[$c][2] = RealEstateRent::round($est[$c][2] + (float)($q['commission'] ?? 0), $c);
            }
        }
        $out['estimates'] = ['title' => $T('re_rep_estimates'), 'columns' => [$T('re_rep_currency'), $T('re_rep_count'), $T('re_rep_amount'), $T('re_rep_commission')],
            'rows' => array_map(function ($c) use ($est) { return [$c, $est[$c][0], $est[$c][1], $est[$c][2]]; }, array_keys($est))];
        return $out;
    }
}
