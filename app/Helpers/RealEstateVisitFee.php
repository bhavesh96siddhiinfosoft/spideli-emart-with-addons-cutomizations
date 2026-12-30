<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Value;

/**
 * F100 (client point 100, answers 30 Dec; docs/RE-VISIT-FEES-PLAN.md V1-V8, P1-P7): Real Estate visit fees.
 *
 * The agency or owner sets re_properties.visitFee; when a visit is planned (Store panel / owner app) the request gets
 *   re_requests.visitFee     {amount, currency, commission, commissionPercent, payeeType "agency"|"owner", payeeUid}
 *   re_requests.visitPayment {status "unpaid"|"paid"|"proof_sent"|"paid_outside"|"refunded", payBy, method, reference,
 *                             paidAt, proof {url, note, sentAt, decidedAt, refusedReason}, commissionOwed,
 *                             commissionStatus "owed"|"received", refundedAt, refundReason}
 *   re_requests.visitReport  {reason, at, decision "refunded"|"closed", note, decidedAt, decidedBy}   (client's no-show report)
 * The website takes the payment (the payee's share to its wallet at once, V2); the Store panel accepts proofs and cancels.
 *
 * This is the admin's part:
 *  - the region's commission % (re_settings.visitFeeCommissionPercent, V3);
 *  - payBy(): 48 h before the visit, or 2 h before when the visit was planned less than 48 h ahead (V5, P3);
 *  - the job: a planned visit with a fee still unpaid at payBy is cancelled; the client and the payee are told (V5);
 *  - refund(): the client refunded in full, the payee's share taken back (may go below 0), the commission returned (P2);
 *  - decideReport(): the admin refunds (refund()) or closes a no-show report (V8, P4);
 *  - commissionReceived(): the commission owed on a fee paid outside Spideli is marked received (P1).
 * Wallet lines have fixed ids (created only if new), so nothing is ever refunded twice.
 */
class RealEstateVisitFee
{
    const HOURS_BEFORE = 48;       // V5: unpaid this long before the visit = cancelled
    const SHORT_NOTICE_HOURS = 2;  // P3: a visit planned less than 48 h ahead: until 2 h before it
    const CLIENT_REFUND_HOURS = 24; // V7
    const REPORT_HOURS = 72;       // V8, P4: from the visit time
    const PAY_STATUSES = ['unpaid', 'paid', 'proof_sent', 'paid_outside', 'refunded'];

    public static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }

    /** The visit's time: answer.visitAt. */
    public static function visitAt(array $req)
    {
        $v = $req['answer']['visitAt'] ?? null;
        return $v instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($v) : null;
    }

    /** V5 / P3: until when the client may pay (or send a proof). */
    public static function payBy(\DateTimeInterface $visitAt, \DateTimeInterface $plannedAt)
    {
        $visit = \DateTimeImmutable::createFromInterface($visitAt);
        if ($visit->getTimestamp() - $plannedAt->getTimestamp() >= self::HOURS_BEFORE * 3600) {
            return $visit->modify('-' . self::HOURS_BEFORE . ' hours');
        }
        return $visit->modify('-' . self::SHORT_NOTICE_HOURS . ' hours');
    }

    /** The deadline of a request: visitPayment.payBy, else worked out from the visit and its planning. */
    public static function deadline(array $req)
    {
        if (($req['visitPayment']['payBy'] ?? null) instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($req['visitPayment']['payBy']);
        }
        $at = self::visitAt($req);
        if (!$at) {
            return null;
        }
        $planned = $req['visitPlannedAt'] ?? ($req['updatedAt'] ?? null);
        return self::payBy($at, $planned instanceof \DateTimeInterface ? $planned : $at->modify('-10 years'));
    }

    public static function hasFee(array $req)
    {
        return ($req['kind'] ?? '') === 'visit' && is_numeric($req['visitFee']['amount'] ?? null) && (float)$req['visitFee']['amount'] > 0;
    }

    public static function payStatus(array $req)
    {
        $s = (string)($req['visitPayment']['status'] ?? 'unpaid');
        return in_array($s, self::PAY_STATUSES, true) ? $s : 'unpaid';
    }

    /** V5: a planned visit with a fee, not paid (nor a proof waiting for the payee) after its deadline. */
    public static function isUnpaidLate(array $req, \DateTimeInterface $now)
    {
        if (!self::hasFee($req) || ($req['status'] ?? '') !== 'visit_planned' || self::payStatus($req) !== 'unpaid') {
            return false;
        }
        $by = self::deadline($req);
        return $by !== null && $by <= $now;
    }

    /** The visits to cancel now: [id => request]. */
    public static function due(Firestore $db, \DateTimeInterface $now)
    {
        $out = [];
        foreach ($db->query('re_requests', [['kind', '==', 'visit'], ['status', '==', 'visit_planned']]) as $row) {
            if (self::isUnpaidLate($row['data'], $now)) {
                $out[$row['id']] = $row['data'];
            }
        }
        return $out;
    }

    /** Cancels one unpaid visit (read again in the transaction). 'cancelled' or 'skipped'. */
    public static function cancelUnpaid(Firestore $db, $id, \DateTimeInterface $now)
    {
        $res = $db->transaction(function ($t) use ($id, $now) {
            $doc = $t->get('re_requests/' . $id);
            $r = $doc['data'] ?? null;
            if (!$r || !self::isUnpaidLate($r, $now)) {
                return null;
            }
            $t->update('re_requests/' . $id, [
                'status' => 'cancelled', 'cancelReason' => 'visit_fee_unpaid', 'cancelledBy' => 'system',
                'cancelledAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp(),
            ]);
            return $r;
        });
        if (!$res) {
            return 'skipped';
        }
        $values = ['property' => self::propertyTitle($db, $res), 'date' => self::visitText($res)];
        foreach (array_filter([(string)($res['clientId'] ?? ''), (string)($res['visitFee']['payeeUid'] ?? '')]) as $uid) {
            self::notify($db, $uid, 're_visit_unpaid_cancelled', $values, $id);
        }
        return 'cancelled';
    }

    /**
     * P2: the client refunded in full (wallet), the payee's share taken back (its balance may go below 0), the commission
     * returned. Only a fee paid through Spideli (status "paid"). Returns 'refunded' or 'skipped'.
     */
    public static function refund(Firestore $db, $id, $reason)
    {
        return $db->transaction(function ($t) use ($id, $reason) {
            $doc = $t->get('re_requests/' . $id);
            $r = $doc['data'] ?? null;
            if (!$r || !self::hasFee($r) || self::payStatus($r) !== 'paid') {
                return 'skipped';
            }
            $fee = $r['visitFee'];
            $cur = (string)($fee['currency'] ?? '');
            $d = RealEstateEstimate::decimals($cur);
            $amount = round((float)$fee['amount'], $d);
            $share = round($amount - (float)($fee['commission'] ?? 0), $d);
            $clientId = (string)($r['clientId'] ?? '');
            $payee = (string)($fee['payeeUid'] ?? '');
            $client = preg_match(RealEstate::ID, $clientId) ? $t->get('users/' . $clientId) : null;
            $owner = preg_match(RealEstate::ID, $payee) ? $t->get('users/' . $payee) : null;
            if (!$client || !$owner) {
                throw new \RuntimeException('Real Estate visit ' . $id . ': the client or the payee is missing');
            }
            $cb = is_numeric($client['data']['wallet_amount'] ?? null) ? (float)$client['data']['wallet_amount'] : 0.0;
            $ob = is_numeric($owner['data']['wallet_amount'] ?? null) ? (float)$owner['data']['wallet_amount'] : 0.0;
            $t->update('users/' . $clientId, ['wallet_amount' => RealEstate::num(round($cb + $amount, $d))]);
            $t->update('users/' . $payee, ['wallet_amount' => RealEstate::num(round($ob - $share, $d))]);
            $line = ['payment_method' => 'Wallet', 'payment_status' => 'success', 'order_id' => $id, 'date' => Value::serverTimestamp(), 'serviceType' => RealEstate::FLAG];
            $t->create('wallet/re_visit_refund_' . $id . '_c', $line + ['id' => 're_visit_refund_' . $id . '_c', 'user_id' => $clientId,
                'amount' => RealEstate::num($amount), 'isTopUp' => true, 'transactionUser' => 'user', 'note' => 'Real Estate visit fee refunded']);
            $t->create('wallet/re_visit_refund_' . $id . '_p', $line + ['id' => 're_visit_refund_' . $id . '_p', 'user_id' => $payee,
                'amount' => RealEstate::num($share), 'isTopUp' => false, 'transactionUser' => 'driver', 'note' => 'Real Estate visit fee taken back (refund)']);
            $t->update('re_requests/' . $id, [
                'visitPayment.status' => 'refunded', 'visitPayment.refundedAt' => Value::serverTimestamp(),
                'visitPayment.refundReason' => (string)$reason, 'updatedAt' => Value::serverTimestamp(),
            ]);
            return 'refunded';
        });
    }

    /** V8 / P4: a no-show report waiting for the admin. */
    public static function reportOpen(array $req)
    {
        return !empty($req['visitReport']['at']) && empty($req['visitReport']['decision']);
    }

    /** The admin's decision on a report: 'refund' (refund() + closes the report) or 'close'. */
    public static function decideReport(Firestore $db, $id, $decision, $note, $by)
    {
        $doc = $db->get('re_requests/' . $id);
        $r = $doc['data'] ?? null;
        if (!$r || !self::reportOpen($r) || !in_array($decision, ['refund', 'close'], true)) {
            return 'skipped';
        }
        if ($decision === 'refund' && self::refund($db, $id, 'no_show_report') !== 'refunded') {
            return 'not_refundable';
        }
        $db->batch([$db->write('update', 're_requests/' . $id, [
            'visitReport.decision' => $decision === 'refund' ? 'refunded' : 'closed', 'visitReport.note' => mb_substr((string)$note, 0, 300),
            'visitReport.decidedAt' => Value::serverTimestamp(), 'visitReport.decidedBy' => (string)$by, 'updatedAt' => Value::serverTimestamp(),
        ])]);
        self::notify($db, (string)($r['clientId'] ?? ''), 're_visit_report_answered', [
            'property' => self::propertyTitle($db, $r),
            'decision' => $decision === 'refund' ? trans('lang.re_visit_report_refunded_text') : trans('lang.re_visit_report_closed_text'),
            'note' => (string)$note,
        ], $id);
        return $decision === 'refund' ? 'refunded' : 'closed';
    }

    /** P1: the commission owed on a fee paid outside Spideli, received. */
    public static function commissionReceived(Firestore $db, $id, $by)
    {
        return $db->transaction(function ($t) use ($id, $by) {
            $doc = $t->get('re_requests/' . $id);
            $r = $doc['data'] ?? null;
            if (!$r || self::payStatus($r) !== 'paid_outside' || ($r['visitPayment']['commissionStatus'] ?? '') !== 'owed') {
                return 'skipped';
            }
            $t->update('re_requests/' . $id, ['visitPayment.commissionStatus' => 'received', 'visitPayment.commissionReceivedAt' => Value::serverTimestamp(),
                'visitPayment.commissionReceivedBy' => (string)$by, 'updatedAt' => Value::serverTimestamp()]);
            return 'received';
        });
    }

    /* ------------------------------------------------------------ helpers */

    public static function propertyTitle(Firestore $db, array $req)
    {
        $pid = (string)($req['propertyId'] ?? '');
        $p = preg_match(RealEstate::ID, $pid) ? $db->get('re_properties/' . $pid) : null;
        return (string)($p['data']['title'] ?? ($req['propertyTitle'] ?? ''));
    }

    public static function visitText(array $req)
    {
        $at = self::visitAt($req);
        return $at ? $at->setTimezone(new \DateTimeZone(config('app.timezone') ?: 'UTC'))->format('d M Y H:i') : '';
    }

    protected static function notify(Firestore $db, $uid, $type, array $values, $id)
    {
        try {
            if (preg_match(RealEstate::ID, (string)$uid)) {
                (app()->bound(\App\Finance\Notifier::class) ? app(\App\Finance\Notifier::class) : new \App\Finance\Notifier($db))->send((string)$uid, $type, $values, ['requestId' => (string)$id]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
