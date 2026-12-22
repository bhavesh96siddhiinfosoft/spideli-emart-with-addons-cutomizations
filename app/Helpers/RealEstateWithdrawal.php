<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Value;

/**
 * Spideli Real Estate, agency withdrawals (user, 9 Dec): an agency's owner asks in the Store panel to withdraw money from
 * its Spideli wallet (the amount leaves the wallet at once: re_withdrawals/{id} status "pending" + the line wallet/{id}_w);
 * the admin pays it by hand and ACCEPTS it ("paid"), or REJECTS it with a note: the amount goes back to the agency owner's
 * wallet (+ the line wallet/{id}_r). One Firestore transaction each, the withdrawal read again inside it.
 *
 *   re_withdrawals/{rew_...}  agencyId, userId (the agency owner), amount, currency, method (bank | stripe | razorpay |
 *                             paypal | flutterwave), details (the account to pay, copied at the request), note, status,
 *                             adminNote, paymentReference, regionId, sectionId, createdAt, decidedAt, decidedBy
 */
class RealEstateWithdrawal
{
    const STATUSES = ['pending', 'paid', 'rejected'];
    /** Overridden by App\Helpers\TravelWithdrawal (the transport companies' withdrawals, same rules). */
    const COLL = 're_withdrawals';
    const SERVICE = RealEstate::FLAG;
    const TX_USER = 'agency';
    const METHODS = ['bank' => 'Bank transfer', 'stripe' => 'Stripe', 'razorpay' => 'RazorPay', 'paypal' => 'PayPal', 'flutterwave' => 'Flutterwave'];

    /** "Pay by hand, then accept": status paid. Returns '' or an error message. */
    public static function accept(Firestore $db, $id, $reference, $note, $by)
    {
        return $db->transaction(function ($t) use ($id, $reference, $note, $by) {
            $doc = $t->get(static::COLL . '/' . $id);
            if (!$doc || ($doc['data']['status'] ?? '') !== 'pending') {
                return trans('lang.re_wd_not_pending');
            }
            $line = $t->get('wallet/' . $id . '_w');
            $t->update(static::COLL . '/' . $id, [
                'status' => 'paid', 'paymentReference' => mb_substr(trim((string)$reference), 0, 100), 'adminNote' => mb_substr(trim((string)$note), 0, 500),
                'decidedAt' => Value::serverTimestamp(), 'decidedBy' => (string)$by, 'updatedAt' => Value::serverTimestamp(),
            ]);
            if ($line) {
                $t->update('wallet/' . $id . '_w', ['payment_status' => 'success']);
            }
            return '';
        });
    }

    /** Rejected with a note: the amount back to the agency owner's wallet. Returns '' or an error message. */
    public static function reject(Firestore $db, $id, $note, $by)
    {
        $note = mb_substr(trim((string)$note), 0, 500);
        if ($note === '') {
            return trans('lang.re_reason_required');
        }
        return $db->transaction(function ($t) use ($id, $note, $by) {
            $doc = $t->get(static::COLL . '/' . $id);
            $w = $doc['data'] ?? null;
            if (!$w || ($w['status'] ?? '') !== 'pending') {
                return trans('lang.re_wd_not_pending');
            }
            $uid = (string)($w['userId'] ?? '');
            $u = preg_match(RealEstate::ID, $uid) ? $t->get('users/' . $uid) : null;
            if (!$u) {
                throw new \RuntimeException(static::COLL . ' ' . $id . ': no owner account to refund');
            }
            $line = $t->get('wallet/' . $id . '_w');
            $d = in_array(strtoupper((string)($w['currency'] ?? '')), RealEstateEstimate::ZERO_DECIMAL, true) ? 0 : 2;
            $amount = round(is_numeric($w['amount'] ?? null) ? (float)$w['amount'] : 0.0, $d);
            $balance = is_numeric($u['data']['wallet_amount'] ?? null) ? (float)$u['data']['wallet_amount'] : 0.0;
            $t->update('users/' . $uid, ['wallet_amount' => RealEstate::num(round($balance + $amount, $d))]);
            $t->create('wallet/' . $id . '_r', [
                'id' => $id . '_r', 'user_id' => $uid, 'amount' => RealEstate::num($amount), 'isTopUp' => true,
                'note' => 'Withdrawal refused: amount returned', 'payment_method' => 'Wallet', 'payment_status' => 'success',
                'transactionUser' => static::TX_USER, 'serviceType' => static::SERVICE, 'order_id' => $id, 'date' => Value::serverTimestamp(),
            ]);
            if ($line) {
                $t->update('wallet/' . $id . '_w', ['payment_status' => 'Refused']);
            }
            $t->update(static::COLL . '/' . $id, [
                'status' => 'rejected', 'adminNote' => $note, 'decidedAt' => Value::serverTimestamp(), 'decidedBy' => (string)$by,
                'updatedAt' => Value::serverTimestamp(),
            ]);
            return '';
        });
    }

    /** The account to pay, as lines for the admin ("Bank: ...", "Account: ..."). */
    public static function detailLines(array $w)
    {
        $d = is_array($w['details'] ?? null) ? $w['details'] : [];
        $labels = ['holderName' => 're_wd_holder', 'bankName' => 're_wd_bank', 'branchName' => 're_wd_branch', 'accountNumber' => 're_wd_account',
            'otherDetails' => 're_wd_other', 'accountId' => 're_wd_account_id', 'email' => 'email'];
        $out = [];
        foreach ($labels as $k => $label) {
            if (isset($d[$k]) && is_scalar($d[$k]) && trim((string)$d[$k]) !== '') {
                $out[] = trans('lang.' . $label) . ': ' . trim((string)$d[$k]);
            }
        }
        return $out;
    }
}
