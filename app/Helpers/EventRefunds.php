<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Value;

/**
 * F5 (decision 30 Nov): when the admin cancels an event, every paid order is refunded in full to the buyer's main
 * Spideli wallet, whatever the payment method. One Firestore transaction per order, so a failure stops nothing else
 * and the run can be repeated: the refund line wallet/refund_event_{orderId} is created once (as the admin's order
 * refunds use wallet/refund_{orderId}), and an order already refunded is skipped.
 */
class EventRefunds
{
    const NOTE = 'Event tickets refunded';

    /** Refunds the paid orders of the event. ['refunded' => n, 'amount' => [cur => sum], 'failed' => [orderId => reason]] */
    public static function refundEvent(Firestore $db, $eventId, $by = '')
    {
        $out = ['refunded' => 0, 'amount' => [], 'failed' => []];
        foreach ($db->query('event_orders', [['eventId', '==', $eventId]], [], 5000) as $r) {
            if (($r['data']['status'] ?? '') !== 'paid') {
                continue;
            }
            try {
                $amount = self::refundOrder($db, $r['id'], $by);
                if ($amount !== null) {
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

    /** The amount refunded, or null when there was nothing to do. */
    public static function refundOrder(Firestore $db, $orderId, $by = '')
    {
        return $db->transaction(function ($t) use ($orderId, $by) {
            $order = $t->get('event_orders/' . $orderId);
            if (!$order || ($order['data']['status'] ?? '') !== 'paid') {
                return null;
            }
            $o = $order['data'];
            $uid = (string)($o['userId'] ?? '');
            if (!preg_match(EventTickets::ID, $uid)) {
                throw new \RuntimeException('order without a customer');
            }
            $refundPath = 'wallet/refund_event_' . $orderId;
            $existing = $t->get($refundPath);
            $user = $t->get('users/' . $uid);
            if (!$user) {
                throw new \RuntimeException('customer not found');
            }
            $tickets = [];
            foreach ((array)($o['ticketIds'] ?? []) as $tid) {
                if (is_string($tid) && preg_match(EventTickets::ID, $tid) && ($doc = $t->get('event_tickets/' . $tid))) {
                    $tickets[] = $tid;
                }
            }
            $amount = round(is_numeric($o['total'] ?? null) ? (float)$o['total'] : 0, 2);
            $now = Value::serverTimestamp();
            if (!$existing && $amount > 0) {
                $balance = is_numeric($user['data']['wallet_amount'] ?? null) ? (float)$user['data']['wallet_amount'] : 0;
                $t->create($refundPath, [
                    'id' => 'refund_event_' . $orderId, 'user_id' => $uid, 'amount' => $amount, 'isTopUp' => true,
                    'note' => self::NOTE, 'payment_method' => 'Wallet', 'payment_status' => 'success',
                    'transactionUser' => 'customer', 'order_id' => $orderId, 'serviceType' => EventTickets::FLAG, 'date' => $now,
                ]);
                $t->update('users/' . $uid, ['wallet_amount' => round($balance + $amount, 2)]);
            }
            $t->update('event_orders/' . $orderId, ['status' => 'refunded', 'refundedAt' => $now, 'refundReason' => 'event_canceled', 'refundedBy' => (string)$by]);
            foreach ($tickets as $tid) {
                $t->update('event_tickets/' . $tid, ['status' => 'refunded', 'updatedAt' => $now]);
            }
            return $existing ? 0.0 : $amount;
        });
    }
}
