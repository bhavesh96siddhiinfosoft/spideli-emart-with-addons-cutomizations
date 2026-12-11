<?php

namespace App\Finance;

/**
 * F11 phase 2 (user, 11 Dec 2026: "Store asks the admin, instantly"): the Partner Panel lives in the Store panel, the money
 * engine here. The Store panel sends a signed request (POST /api/partner-bridge) for each insurance action of a partner; this
 * class checks the signature, the partner (an approved insurance company of the Partner Panel, switched on) and that the item
 * belongs to it, then runs the same Insurance code as the admin's buttons (ledger, audit, customer notification).
 *
 * Signature: X-Bridge-Time (unix seconds, at most 5 minutes old) and X-Bridge-Signature = HMAC-SHA256(time . "." . body) with
 * a key derived from the Firebase service account both panels already hold (no new setting). Body JSON: {uid, action, params}.
 */
class PartnerBridge
{
    public const MAX_AGE = 300;
    public const ACTIONS = ['product.save', 'quote.suggest', 'quote.price', 'quote.refuse', 'policy.activate', 'policy.refuse', 'policy.cancel',
        'policy.keep', 'policy.renewal-premium', 'claim.review', 'claim.info', 'claim.approve', 'claim.pay', 'claim.reject', 'file'];

    private $db;
    private $notifier;

    public function __construct(Firestore $db = null, $notifier = null)
    {
        $this->db = $db ?: app(Firestore::class);
        $this->notifier = $notifier ?: new Notifier($this->db);
    }

    /** The shared key: HMAC of a fixed label with the service account's private key (identical in every panel). */
    public static function key($credentialsPath = null)
    {
        $c = json_decode((string)@file_get_contents($credentialsPath ?: storage_path('app/firebase/credentials.json')), true);
        $pk = (string)($c['private_key'] ?? '');
        if ($pk === '') {
            throw new \RuntimeException('No Firebase service account for the partner bridge.');
        }
        return hash_hmac('sha256', 'spideli-partner-bridge-v1', $pk);
    }

    public static function sign($time, $body, $key = null)
    {
        return hash_hmac('sha256', $time . '.' . $body, $key ?: self::key());
    }

    /** [status, body] for a raw request. */
    public function handle($time, $signature, $body)
    {
        if (!ctype_digit((string)$time) || abs(time() - (int)$time) > self::MAX_AGE || !is_string($signature)
            || !hash_equals(self::sign((string)$time, (string)$body), $signature)) {
            return [401, ['ok' => false, 'message' => 'Bad signature.']];
        }
        $req = json_decode((string)$body, true);
        $uid = (string)($req['uid'] ?? '');
        $action = (string)($req['action'] ?? '');
        $params = is_array($req['params'] ?? null) ? $req['params'] : [];
        if (!preg_match(Partners::ID, $uid) || !in_array($action, self::ACTIONS, true)) {
            return [400, ['ok' => false, 'message' => 'Bad request.']];
        }
        $user = $this->db->get('users/' . $uid);
        $u = $user['data'] ?? [];
        $pid = (string)($u['partnerId'] ?? '');
        $partner = preg_match(Partners::ID, $pid) ? (new Partners($this->db))->get($pid) : null;
        if (!$user || !in_array($u['role'] ?? '', ['partner', 'partner_staff'], true) || ($u['active'] ?? true) === false
            || !$partner || ($partner['isActive'] ?? true) === false) {
            return [403, ['ok' => false, 'message' => 'This account cannot act for a partner.']];
        }
        if (Partners::status($partner) !== 'approved') {
            return [403, ['ok' => false, 'message' => 'Your company must be approved by Spideli first.']];
        }
        if (Partners::type($partner) !== 'insurance') {
            return [403, ['ok' => false, 'message' => 'Only insurance companies manage insurance products.']];
        }
        Audit::$actor = ['id' => 'partner:' . $uid, 'email' => (string)($u['email'] ?? ''), 'role' => 'partner'];
        try {
            return [200, ['ok' => true] + $this->run($action, $params, $uid, $partner)];
        } catch (FinanceException $e) {
            return [422, ['ok' => false, 'message' => __($e->getMessage())]];
        } catch (FirestoreError $e) {
            report($e);
            return [503, ['ok' => false, 'message' => 'Firebase refused the request. Nothing was changed.']];
        } finally {
            Audit::$actor = null;
        }
    }

    /* ------------------------------------------------------------ ownership */

    private function product($id, array $partner)
    {
        $p = is_string($id) && preg_match(Partners::ID, $id) ? $this->db->get('insurance_products/' . $id) : null;
        if (!$p || ($p['data']['partnerId'] ?? '') !== $partner['id']) {
            throw new FinanceException('missing', 'This product is not one of yours.');
        }
        return $p['data'] + ['id' => $id];
    }

    private function quote($id, array $partner)
    {
        $q = is_string($id) && preg_match(Partners::ID, $id) ? $this->db->get('insurance_quotes/' . $id) : null;
        if (!$q) {
            throw new FinanceException('missing', 'This quote is not one of yours.');
        }
        $this->product((string)($q['data']['productId'] ?? ''), $partner);
        return $q['data'] + ['id' => $id];
    }

    private function policy($id, array $partner)
    {
        $p = is_string($id) && preg_match(Partners::ID, $id) ? $this->db->get('insurance_policies/' . $id) : null;
        if (!$p) {
            throw new FinanceException('missing', 'This policy is not one of yours.');
        }
        $this->product((string)($p['data']['productId'] ?? ''), $partner);
        return $p['data'] + ['id' => $id];
    }

    private function claim($id, array $partner)
    {
        $c = is_string($id) && preg_match(Partners::ID, $id) ? $this->db->get('insurance_claims/' . $id) : null;
        if (!$c) {
            throw new FinanceException('missing', 'This claim is not one of yours.');
        }
        $this->policy((string)($c['data']['policyId'] ?? ''), $partner);
        return $c['data'] + ['id' => $id];
    }

    /** Files the partner uploaded to Firebase Storage itself: [{name, storagePath}] under the given folder only. */
    private static function files($list, $folder)
    {
        $out = [];
        foreach ((array)$list as $d) {
            $name = trim((string)($d['name'] ?? ''));
            $path = (string)($d['storagePath'] ?? '');
            if ($name === '' || mb_strlen($name) > 120 || strpos($path, $folder) !== 0 || strpos($path, '..') !== false || strlen($path) > 500) {
                throw new FinanceException('invalid', 'A document needs its name and a file uploaded from this page.');
            }
            $out[] = ['name' => $name, 'storagePath' => $path];
        }
        if (count($out) > 10) {
            throw new FinanceException('invalid', 'At most 10 documents.');
        }
        return $out;
    }

    private static function day($v)
    {
        return $v instanceof \DateTimeInterface ? $v->format('d M Y') : '';
    }

    private static function date($v)
    {
        $d = is_string($v) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $v, new \DateTimeZone(config('app.timezone'))) : false;
        return $d ?: null;
    }

    /* ------------------------------------------------------------ actions */

    private function run($action, array $in, $uid, array $partner)
    {
        $ins = (new Insurance($this->db))->actingAs('partner:' . $uid);
        $notify = function ($user, $type, array $values, array $data) {
            return $this->notifier->send((string)$user, $type, $values, $data);
        };
        switch ($action) {
            case 'product.save':
                $id = (string)($in['id'] ?? '');
                $existing = $id !== '' ? $this->product($id, $partner) : null;
                $form = (array)($in['input'] ?? []);
                if (!$existing) {
                    // a new product is in the currency of one of the partner's regions
                    $regions = new Regions($this->db);
                    $currencies = array_filter(array_map(function ($r) use ($regions) { return $regions->currencyOf($r); }, (array)($partner['regionIds'] ?? [])));
                    if (!in_array((string)($form['currency'] ?? ''), $currencies, true)) {
                        throw new FinanceException('invalid', 'Choose the currency of one of your regions.');
                    }
                }
                $p = Insurance::productFromInput(['partnerId' => $partner['id']] + $form, [$partner['id'] => $partner], $existing);
                $docs = self::files($in['documents'] ?? [], 'financial_resources/insurance_products/');
                $remove = array_map('intval', (array)($in['removeDocuments'] ?? []));
                $newId = $ins->saveProduct($existing ? $id : null, $p, $docs, $remove);
                return ['id' => $newId, 'message' => 'Product saved.'];

            case 'quote.suggest':
                $q = $this->quote((string)($in['id'] ?? ''), $partner);
                return ['suggestion' => Insurance::suggest($this->product((string)$q['productId'], $partner), (array)($q['answers'] ?? []), $q['frequency'] ?? 'annual')];

            case 'quote.price':
                $q = $this->quote((string)($in['id'] ?? ''), $partner);
                $cur = $q['currency'] ?? '';
                $valid = self::date($in['validUntil'] ?? null);
                $r = $ins->priceQuote($q['id'], [
                    'premium' => Money::toMinor($in['premium'] ?? '', $cur) ?? 0,
                    'installmentAmount' => Money::toMinor($in['installmentAmount'] ?? '', $cur) ?? 0,
                    'deductible' => Money::toMinor($in['deductible'] ?? '', $cur) ?? 0,
                    'coverStart' => self::date($in['coverStart'] ?? null),
                    'validUntil' => $valid ? $valid->setTime(23, 59) : null,
                    'insurerReference' => (string)($in['insurerReference'] ?? ''),
                ]);
                $notify($r['userId'] ?? '', 'insurance_quote_ready', ['productName' => $r['productName'] ?? '',
                    'amount' => Money::format((int)$r['installmentAmount'], $cur) . ' (' . ($r['frequency'] ?? '') . ')', 'validUntil' => self::day($r['validUntil'])], ['quoteId' => $q['id']]);
                return ['message' => 'Quote sent to the customer.'];

            case 'quote.refuse':
                $q = $this->quote((string)($in['id'] ?? ''), $partner);
                $reason = trim((string)($in['reason'] ?? ''));
                $r = $ins->refuseQuote($q['id'], $reason);
                $notify($r['userId'] ?? '', 'insurance_quote_rejected', ['productName' => $r['productName'] ?? '', 'reason' => $reason], ['quoteId' => $q['id']]);
                return ['message' => 'Quote refused.'];

            case 'policy.activate':
                $p = $this->policy((string)($in['id'] ?? ''), $partner);
                $docs = self::files($in['documents'] ?? [], 'insurance_policies/' . ($p['userId'] ?? '-') . '/' . $p['id'] . '/');
                $r = $ins->activate($p['id'], (string)($in['policyNumber'] ?? ''), $docs);
                $notify($p['userId'] ?? '', 'insurance_policy_active', ['productName' => $p['productName'] ?? '', 'policyNumber' => $r['policyNumber'],
                    'coverStart' => self::day($r['coverStart'])], ['policyId' => $p['id']]);
                return ['message' => 'Policy activated.'];

            case 'policy.refuse':
                $p = $this->policy((string)($in['id'] ?? ''), $partner);
                $reason = trim((string)($in['reason'] ?? ''));
                $ins->refusePolicy($p['id'], $reason);
                $notify($p['userId'] ?? '', 'insurance_policy_rejected', ['productName' => $p['productName'] ?? '', 'reason' => $reason], ['policyId' => $p['id']]);
                return ['message' => 'Policy refused; the first premium is back in the customer\'s wallet.'];

            case 'policy.cancel':
            case 'policy.keep':
                $p = $this->policy((string)($in['id'] ?? ''), $partner);
                $cur = $p['currency'] ?? '';
                $cancel = $action === 'policy.cancel';
                $refund = $cancel ? (Money::toMinor($in['refund'] ?? '', $cur) ?? 0) : 0;
                $r = $ins->cancellation($p['id'], $cancel, $refund, trim((string)($in['note'] ?? '')));
                if (!$cancel) {
                    return ['message' => 'The policy is kept.'];
                }
                $notify($p['userId'] ?? '', 'insurance_policy_cancelled', ['productName' => $p['productName'] ?? ''], ['policyId' => $p['id']]);
                return ['message' => 'Policy cancelled.' . ($refund ? ' Refunded from your wallet: ' . Money::format($refund, $cur) . '.' : '')];

            case 'policy.renewal-premium':
                $p = $this->policy((string)($in['id'] ?? ''), $partner);
                $cur = $p['currency'] ?? '';
                $amount = Money::toMinor($in['renewalPremium'] ?? '', $cur) ?? 0;
                $ins->setRenewalPremium($p['id'], $amount);
                $notify($p['userId'] ?? '', 'insurance_renewal_due', ['productName' => $p['productName'] ?? '', 'amount' => Money::format((int)$amount, $cur),
                    'renewalDate' => self::day($p['renewalDate'] ?? $p['coverEnd'] ?? null)], ['policyId' => $p['id']]);
                return ['message' => 'Renewal premium changed.'];

            case 'claim.review':
            case 'claim.info':
            case 'claim.approve':
            case 'claim.pay':
            case 'claim.reject':
                $c = $this->claim((string)($in['id'] ?? ''), $partner);
                $cur = $c['currency'] ?? '';
                $step = substr($action, 6);
                $text = trim((string)($in['text'] ?? ''));
                $r = $ins->claim($c['id'], $step, $text, Money::toMinor($in['amount'] ?? '', $cur));
                $uidC = $r['userId'] ?? '';
                $name = $r['productName'] ?? '';
                $data = ['claimId' => $c['id'], 'policyId' => $r['policyId'] ?? ''];
                $msg = ['review' => ['insurance_claim_received', ['productName' => $name, 'amount' => Money::format((int)($r['amountClaimed'] ?? 0), $cur)], 'Claim under review.'],
                    'info' => ['insurance_claim_info_requested', ['productName' => $name, 'reason' => $text], 'Question sent to the customer.'],
                    'approve' => ['insurance_claim_approved', ['productName' => $name, 'amount' => Money::format((int)($r['approvedAmount'] ?? 0), $cur)], 'Claim approved. Pay it to the customer when ready.'],
                    'pay' => ['insurance_claim_paid', ['productName' => $name, 'amount' => Money::format((int)($r['paidAmount'] ?? 0), $cur)], 'Claim paid from your wallet to the customer\'s Finance wallet.'],
                    'reject' => ['insurance_claim_rejected', ['productName' => $name, 'reason' => $text], 'Claim rejected.']][$step];
                $notify($uidC, $msg[0], $msg[1], $data);
                return ['message' => $msg[2]];

            case 'file':
                $kind = (string)($in['kind'] ?? '');
                $index = (int)($in['index'] ?? -1);
                $id = (string)($in['id'] ?? '');
                $doc = ['product' => function () use ($id, $partner) { return $this->product($id, $partner); },
                    'quote' => function () use ($id, $partner) { return $this->quote($id, $partner); },
                    'policy' => function () use ($id, $partner) { return $this->policy($id, $partner); },
                    'claim' => function () use ($id, $partner) { return $this->claim($id, $partner); }][$kind] ?? null;
                if (!$doc) {
                    throw new FinanceException('invalid', 'Unknown document.');
                }
                $d = $doc()['documents'][$index] ?? null;
                $path = is_array($d) ? (string)($d['storagePath'] ?? '') : (is_string($d) ? $d : '');
                if ($path === '' || strpos($path, '..') !== false) {
                    throw new FinanceException('missing', 'This document does not exist.');
                }
                return ['url' => Storage::signedUrl($path)];
        }
        throw new FinanceException('invalid', 'Unknown action.');
    }
}
