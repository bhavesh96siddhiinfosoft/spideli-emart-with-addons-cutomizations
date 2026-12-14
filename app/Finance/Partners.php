<?php

namespace App\Finance;

/**
 * F11 (client, 9-11 Dec 2026): the Partner Panel. Finance, insurance and project management companies sign up, sign in and
 * work in the Store panel (client's Option 1); the admin keeps seeing and managing everything here.
 *
 * The partner list is the EXISTING insurance_partners collection (the insurers products already point to through partnerId),
 * extended to the three types:
 *   insurance_partners/{id} = { name, licenceNumber, country, contact,                          (as before)
 *       type: insurance | finance | project (missing = insurance), legalName, registrationNumber, email, phone {countryCode,
 *       phoneNumber}, address, city, regionIds [], authorId (the owner's uid; missing = made in the admin, no sign-in),
 *       isActive, verification {status pending | approved | refused, reason, at, by}, isDocumentVerify,
 *       documents {registration, licence: {name, url, status, reason, uploadedAt, ...}}, commissionPercent (null = the general
 *       percentage of the Finance settings), createdBy, createdAt, updatedAt }
 *   users/{uid} role "partner" (the company's owner) or "partner_staff", partnerId.
 *
 * Money: each partner has a Finance ledger account per currency, partner_{partnerId}_{CUR} (kind "partner", made by its first
 * credit, phases 2-4). Withdrawals: the partner asks in the Store panel (partner_withdrawals/{id}, status pending); the admin
 * pays it outside Spideli and marks it paid here, which posts partner_withdrawal (partner account -> platform), or rejects it.
 */
class Partners
{
    public const TYPES = ['insurance', 'finance', 'project'];
    /** The documents a partner sends (both required before the admin can approve the company). */
    public const DOCUMENTS = [
        'registration' => 'Company registration certificate',
        'licence' => 'Operating licence or approval',
    ];
    public const ID = '/^[A-Za-z0-9_-]{1,128}$/';

    private $db;

    public function __construct(Firestore $db = null)
    {
        $this->db = $db ?: app(Firestore::class);
    }

    public static function type(array $p)
    {
        return in_array($p['type'] ?? '', self::TYPES, true) ? $p['type'] : 'insurance';
    }

    /** admin (made here, no sign-in) | off | pending | approved | refused */
    public static function status(array $p)
    {
        if (($p['isActive'] ?? true) === false) {
            return 'off';
        }
        if (empty($p['authorId'])) {
            return 'admin';
        }
        $s = (string)($p['verification']['status'] ?? 'pending');
        return in_array($s, ['approved', 'refused'], true) && ($s !== 'approved' || ($p['isDocumentVerify'] ?? false) === true) ? $s : 'pending';
    }

    /** [rows => [key, name, status, url, reason, uploadedAt], complete => both approved] */
    public static function documents(array $p)
    {
        $docs = is_array($p['documents'] ?? null) ? $p['documents'] : [];
        $rows = [];
        $complete = true;
        foreach (self::DOCUMENTS as $key => $name) {
            $d = is_array($docs[$key] ?? null) ? $docs[$key] : null;
            $st = $d && !empty($d['url']) ? (string)($d['status'] ?? 'pending') : 'missing';
            $rows[] = ['key' => $key, 'name' => $name, 'status' => $st, 'url' => (string)($d['url'] ?? ''), 'reason' => (string)($d['reason'] ?? ''),
                'uploadedAt' => $d['uploadedAt'] ?? null];
            if ($st !== 'approved') {
                $complete = false;
            }
        }
        return ['rows' => $rows, 'complete' => $complete];
    }

    public function get($id)
    {
        if (!is_string($id) || !preg_match(self::ID, $id)) {
            return null;
        }
        $doc = $this->db->get('insurance_partners/' . $id);
        return $doc ? $doc['data'] + ['id' => $id] : null;
    }

    private function by()
    {
        return (string)optional(auth()->user())->email;
    }

    /** Approve or refuse one document (a refusal needs a reason; it takes back an approval of the company). */
    public function reviewDocument($id, $key, $action, $reason = '')
    {
        $p = $this->get($id);
        if (!$p || !isset(self::DOCUMENTS[$key]) || !in_array($action, ['approve', 'refuse'], true)) {
            throw new FinanceException('missing', 'This partner or document no longer exists.');
        }
        $doc = $p['documents'][$key] ?? null;
        if (!is_array($doc) || empty($doc['url'])) {
            throw new FinanceException('invalid', 'The partner has not sent this document yet.');
        }
        $reason = trim((string)$reason);
        if ($action === 'refuse' && $reason === '') {
            throw new FinanceException('invalid', 'Give the reason for the refusal.');
        }
        $by = $this->by();
        $upd = [
            'documents.' . $key . '.status' => $action === 'approve' ? 'approved' : 'refused',
            'documents.' . $key . '.reason' => $action === 'refuse' ? mb_substr($reason, 0, 300) : '',
            'documents.' . $key . '.reviewedAt' => Value::serverTimestamp(),
            'documents.' . $key . '.reviewedBy' => $by,
            'updatedAt' => Value::serverTimestamp(),
        ];
        if ($action === 'refuse' && ($p['verification']['status'] ?? '') === 'approved') {
            $upd['verification'] = ['status' => 'pending', 'reason' => '', 'at' => Value::serverTimestamp(), 'by' => $by];
            $upd['isDocumentVerify'] = false;
        }
        $this->db->batch([
            $this->db->write('update', 'insurance_partners/' . $id, $upd),
            Audit::write($this->db, 'partner.document_' . $action, 'insurance_partners', $id, null, ['document' => $key], $reason),
        ]);
    }

    /** Approve the company (both documents approved), refuse it with a reason, or set it back to pending. */
    public function verify($id, $action, $reason = '')
    {
        $p = $this->get($id);
        if (!$p || empty($p['authorId'])) {
            throw new FinanceException('missing', 'This partner has no sign-in account to approve.');
        }
        $status = ['approve' => 'approved', 'refuse' => 'refused', 'reset' => 'pending'][$action] ?? null;
        if (!$status) {
            throw new FinanceException('invalid', 'Unknown action.');
        }
        $reason = trim((string)$reason);
        if ($status === 'approved' && !self::documents($p)['complete']) {
            throw new FinanceException('invalid', 'Approve both documents first.');
        }
        if ($status === 'refused' && $reason === '') {
            throw new FinanceException('invalid', 'Give the reason for the refusal.');
        }
        $this->db->batch([
            $this->db->write('update', 'insurance_partners/' . $id, [
                'verification' => ['status' => $status, 'reason' => $status === 'refused' ? mb_substr($reason, 0, 300) : '', 'at' => Value::serverTimestamp(), 'by' => $this->by()],
                'isDocumentVerify' => $status === 'approved',
                'updatedAt' => Value::serverTimestamp(),
            ]),
            Audit::write($this->db, 'partner.verify_' . $status, 'insurance_partners', $id, ['status' => $p['verification']['status'] ?? 'pending'], ['status' => $status], $reason),
        ]);
        return $status;
    }

    /** The company's sign-in accounts: the owner and its staff (uids). */
    public function accountIds($id)
    {
        $uids = [];
        foreach ($this->db->query('users', [['partnerId', '==', $id]], [], 500) as $u) {
            if (in_array($u['data']['role'] ?? '', ['partner', 'partner_staff'], true)) {
                $uids[] = $u['id'];
            }
        }
        return $uids;
    }

    /**
     * Switches the company off (its owner and staff can no longer sign in) or back on. The sign-ins are switched first;
     * a staff member switched off by the owner stays off when the company comes back on.
     */
    public function setActive($id, $on, AuthAccounts $auth = null)
    {
        $p = $this->get($id);
        if (!$p) {
            throw new FinanceException('missing', 'This partner no longer exists.');
        }
        $auth = $auth ?: new AuthAccounts($this->db);
        $writes = [];
        foreach ($this->db->query('users', [['partnerId', '==', $id]], [], 500) as $u) {
            $d = $u['data'];
            if (!in_array($d['role'] ?? '', ['partner', 'partner_staff'], true)) {
                continue;
            }
            if ($on && ($d['role'] ?? '') === 'partner_staff' && ($d['active'] ?? true) === false) {
                continue;   // switched off by the company's owner
            }
            $auth->setDisabled($u['id'], !$on);
        }
        $writes[] = $this->db->write('update', 'insurance_partners/' . $id, ['isActive' => (bool)$on, 'updatedAt' => Value::serverTimestamp()]);
        $writes[] = Audit::write($this->db, $on ? 'partner.switch_on' : 'partner.switch_off', 'insurance_partners', $id, ['isActive' => !$on], ['isActive' => (bool)$on]);
        $this->db->batch($writes);
    }

    /** Spideli's commission for this partner: a percentage, or null for the general one. */
    public function setCommission($id, $percent)
    {
        $p = $this->get($id);
        if (!$p) {
            throw new FinanceException('missing', 'This partner no longer exists.');
        }
        $percent = trim(str_replace(',', '.', (string)$percent));
        if ($percent !== '' && (!is_numeric($percent) || (float)$percent < 0 || (float)$percent > 100)) {
            throw new FinanceException('invalid', 'The commission is a percentage from 0 to 100 (blank = the general one).');
        }
        $value = $percent === '' ? null : round((float)$percent, 2);
        $this->db->batch([
            $this->db->write('update', 'insurance_partners/' . $id, ['commissionPercent' => $value, 'updatedAt' => Value::serverTimestamp()]),
            Audit::write($this->db, 'partner.commission', 'insurance_partners', $id, ['commissionPercent' => $p['commissionPercent'] ?? null], ['commissionPercent' => $value]),
        ]);
        $this->syncFundCommission($id, $value);   // F11 phase 3
        return $value;
    }

    /**
     * F11 phase 3 (user, 14 Dec): a finance partner's funds carry its commission (investment_funds.commission
     * {subscriptionPercent, redemptionPercent}); the app copies it onto each subscription / redemption. Removed when the
     * partner has none: the app then copies the region's investment commission as before (F8).
     */
    public function syncFundCommission($id, $percent)
    {
        $writes = [];
        foreach ($this->db->query('investment_funds', [['partnerId', '==', $id]], [], 500) as $f) {
            $writes[] = $this->db->write('update', 'investment_funds/' . $f['id'], ['commission' => $percent === null ? Value::delete()
                : ['subscriptionPercent' => (float)$percent, 'redemptionPercent' => (float)$percent], 'updatedAt' => Value::serverTimestamp()]);
        }
        if ($writes) {
            $this->db->batch($writes);
        }
        return count($writes);
    }

    /* ------------------------------------------------------------------ money */

    public static function accountId($partnerId, $currency)
    {
        return 'partner_' . $partnerId . '_' . $currency;
    }

    /** The partner's balances: [CUR => minor units]. */
    public function balances($id)
    {
        $out = [];
        foreach ($this->db->query('financial_accounts', [['kind', '==', 'partner'], ['partnerId', '==', $id]], [], 50) as $a) {
            $out[(string)($a['data']['currency'] ?? '')] = (int)($a['data']['balance'] ?? 0);
        }
        ksort($out);
        return $out;
    }

    public function withdrawals($status = null, $partnerId = null)
    {
        $where = [];
        if ($status) {
            $where[] = ['status', '==', $status];
        }
        if ($partnerId) {
            $where[] = ['partnerId', '==', $partnerId];
        }
        $rows = $this->db->query('partner_withdrawals', $where, [], 500);
        usort($rows, function ($a, $b) {
            $x = $a['data']['createdAt'] ?? null;
            $y = $b['data']['createdAt'] ?? null;
            return ($y instanceof \DateTimeInterface ? $y->getTimestamp() : 0) <=> ($x instanceof \DateTimeInterface ? $x->getTimestamp() : 0);
        });
        return $rows;
    }

    /**
     * The admin has paid the partner outside Spideli: the amount leaves the partner's account (partner_withdrawal ->
     * platform_{CUR}), the request becomes "paid" with the payment reference. One transaction; refused when the account
     * does not hold enough.
     */
    public function payWithdrawal($wid, $reference)
    {
        $reference = trim((string)$reference);
        if ($reference === '') {
            throw new FinanceException('invalid', 'Give the payment reference.');
        }
        if (!preg_match(self::ID, (string)$wid)) {
            throw new FinanceException('missing', 'This withdrawal no longer exists.');
        }
        $by = $this->by();
        return $this->db->transaction(function (Transaction $t) use ($wid, $reference, $by) {
            $snap = $t->get('partner_withdrawals/' . $wid);
            if (!$snap) {
                throw new FinanceException('missing', 'This withdrawal no longer exists.');
            }
            $w = $snap['data'];
            if (($w['status'] ?? '') !== 'pending') {
                throw new FinanceException('state_changed', 'This withdrawal is no longer pending.');
            }
            $cur = (string)($w['currency'] ?? '');
            $amount = (int)($w['amountMinor'] ?? 0);
            $pid = (string)($w['partnerId'] ?? '');
            $l = new Ledger();
            $st = Ledger::newState();
            $plan = $l->plan($t, $st, 'partner_withdrawal', $cur, self::accountId($pid, $cur), Ledger::platformId($cur), $amount, 0,
                [(string)($w['userId'] ?? '')], ['kind' => 'partner_withdrawals', 'id' => $wid], 'Partner withdrawal paid: ' . $reference);
            $tx = $l->write($t, $st, $plan, (string)optional(auth()->user())->id);
            $t->update('partner_withdrawals/' . $wid, ['status' => 'paid', 'paymentReference' => mb_substr($reference, 0, 120), 'txId' => $tx['txId'],
                'paidAt' => Value::serverTimestamp(), 'paidBy' => $by, 'updatedAt' => Value::serverTimestamp()]);
            Audit::add($t, 'partner.withdrawal_paid', 'partner_withdrawals', $wid, ['status' => 'pending'], ['status' => 'paid', 'txId' => $tx['txId']], $reference);
            return $tx;
        });
    }

    /** Rejects a pending withdrawal (nothing had left the account yet), with the reason the partner reads. */
    public function rejectWithdrawal($wid, $reason)
    {
        $reason = trim((string)$reason);
        if ($reason === '') {
            throw new FinanceException('invalid', 'Give the reason for the refusal.');
        }
        if (!preg_match(self::ID, (string)$wid)) {
            throw new FinanceException('missing', 'This withdrawal no longer exists.');
        }
        $by = $this->by();
        $this->db->transaction(function (Transaction $t) use ($wid, $reason, $by) {
            $snap = $t->get('partner_withdrawals/' . $wid);
            if (!$snap) {
                throw new FinanceException('missing', 'This withdrawal no longer exists.');
            }
            if (($snap['data']['status'] ?? '') !== 'pending') {
                throw new FinanceException('state_changed', 'This withdrawal is no longer pending.');
            }
            $t->update('partner_withdrawals/' . $wid, ['status' => 'rejected', 'adminNote' => mb_substr($reason, 0, 300), 'rejectedBy' => $by,
                'updatedAt' => Value::serverTimestamp()]);
            Audit::add($t, 'partner.withdrawal_rejected', 'partner_withdrawals', $wid, ['status' => 'pending'], ['status' => 'rejected'], $reason);
        });
    }
}
