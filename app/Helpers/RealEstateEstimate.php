<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Value;

/**
 * Spideli Real Estate, the paid estimate (client 8 Dec, user 9 Dec; REAL-ESTATE-SPEC.txt D7): the website takes the
 * payment (paymentStatus "paid", the money held), the agency answers in the Store panel (done = its share to its wallet;
 * refused = the client refunded). This is the admin's part: an estimate still unanswered after its answerBy is refunded
 * in full to the client's Spideli wallet and closed as "expired" (php artisan realestate:estimate-timeouts, hourly).
 *
 * One Firestore transaction per request: the client's users.wallet_amount, the wallet line wallet/{requestId}_r (a fixed
 * id: created only if new, so a second run cannot refund twice) and the request (paymentStatus "refunded", refundedAt,
 * refundReason "late", status "expired").
 */
class RealEstateEstimate
{
    const OPEN = ['new', 'in_progress', 'visit_planned'];
    const ZERO_DECIMAL = ['XAF', 'XOF', 'GNF', 'RWF'];

    /** When the agency must answer: answerBy (written at payment), else paidAt / createdAt + the region's days. */
    public static function answerBy(array $req, $days)
    {
        if (($req['answerBy'] ?? null) instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($req['answerBy']);
        }
        $from = ($req['paidAt'] ?? null) instanceof \DateTimeInterface ? $req['paidAt'] : (($req['createdAt'] ?? null) instanceof \DateTimeInterface ? $req['createdAt'] : null);
        return $from ? \DateTimeImmutable::createFromInterface($from)->modify('+' . max(1, (int)$days) . ' days') : null;
    }

    /** Whether a request is a paid estimate still waiting for the agency past its deadline. */
    public static function isLate(array $req, $days, \DateTimeInterface $now)
    {
        if (($req['kind'] ?? '') !== 'estimate' || ($req['paymentStatus'] ?? '') !== 'paid' || !in_array($req['status'] ?? 'new', self::OPEN, true)) {
            return false;
        }
        $by = self::answerBy($req, $days);
        return $by !== null && $by <= $now;
    }

    /** The paid estimates past their deadline: [id => request]. Equality filters only (no composite index needed). */
    public static function due(Firestore $db, \DateTimeInterface $now)
    {
        $out = [];
        $days = [];
        foreach ($db->query('re_requests', [['kind', '==', 'estimate'], ['paymentStatus', '==', 'paid']]) as $row) {
            $r = $row['data'];
            $rid = (string)($r['regionId'] ?? '');
            if (!isset($days[$rid])) {
                $days[$rid] = RealEstate::settings($db, $rid)['estimateAnswerDays'];
            }
            if (self::isLate($r, $days[$rid], $now)) {
                $out[$row['id']] = $r;
            }
        }
        return $out;
    }

    public static function decimals($currency)
    {
        return in_array(strtoupper((string)$currency), self::ZERO_DECIMAL, true) ? 0 : 2;
    }

    /**
     * Refunds one late estimate (read again inside the transaction). Returns 'refunded', or 'skipped' when it is not late
     * / not paid any more (answered or refunded in the meantime).
     */
    public static function refundLate(Firestore $db, $id, \DateTimeInterface $now)
    {
        return $db->transaction(function ($t) use ($db, $id, $now) {
            $doc = $t->get('re_requests/' . $id);
            $r = $doc['data'] ?? null;
            if (!$r) {
                return 'skipped';
            }
            $days = RealEstate::settings($db, (string)($r['regionId'] ?? ''))['estimateAnswerDays'];
            if (!self::isLate($r, $days, $now)) {
                return 'skipped';
            }
            $clientId = (string)($r['clientId'] ?? '');
            $client = preg_match(RealEstate::ID, $clientId) ? $t->get('users/' . $clientId) : null;
            $price = is_numeric($r['price'] ?? null) ? (float)$r['price'] : 0.0;
            if (!$client || $price <= 0) {
                throw new \RuntimeException('Real Estate estimate ' . $id . ': no client or no price to refund');
            }
            $d = self::decimals($r['currency'] ?? '');
            $balance = is_numeric($client['data']['wallet_amount'] ?? null) ? (float)$client['data']['wallet_amount'] : 0.0;
            $t->update('users/' . $clientId, ['wallet_amount' => RealEstate::num(round($balance + $price, $d))]);
            $t->create('wallet/' . $id . '_r', [
                'id' => $id . '_r', 'user_id' => $clientId, 'amount' => RealEstate::num(round($price, $d)), 'isTopUp' => true,
                'note' => 'Real Estate estimate refund (no answer in time)', 'payment_method' => 'Wallet', 'payment_status' => 'success',
                'transactionUser' => 'user', 'order_id' => $id, 'date' => Value::serverTimestamp(),
            ]);
            $t->update('re_requests/' . $id, [
                'paymentStatus' => 'refunded', 'refundedAt' => Value::serverTimestamp(), 'refundReason' => 'late',
                'status' => 'expired', 'updatedAt' => Value::serverTimestamp(),
            ]);
            return 'refunded';
        });
    }
}
