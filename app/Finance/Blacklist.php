<?php

namespace App\Finance;

/**
 * F24 (client, 8 Dec 2026; "Tontine" section A): a member who does not repay a loan of their tontine is blacklisted in that
 * tontine, visible to its members only (the user's decision), so that nobody there lends to them again; they come off it
 * once the debt is repaid.
 *
 *   tontine_blacklist/{tontineId}_{uid} = { tontineId, tontineName, userId, displayName, loanId, regionId, reason, since, by }
 *
 * - Added when a group loan is marked defaulted (Loans::markDefault), in the same transaction. A Loan Centre loan has no
 *   group: nothing to add.
 * - Lifted by the daily job when the loan is repaid and the borrower owes their guarantor nothing (F35), or by an admin with
 *   a reason (audited). Written only by the panel; the app reads it (spec APP-SPEC-F24-TONTINE-BLACKLIST.md).
 */
class Blacklist
{
    private $db;

    public function __construct(Firestore $db = null)
    {
        $this->db = $db ?: app(Firestore::class);
    }

    public static function docId($tontineId, $uid)
    {
        return $tontineId . '_' . $uid;
    }

    /** The entry for a loan's borrower in its tontine, or null (a Loan Centre loan). Written in $t; no read. */
    public static function add(Transaction $t, array $loan, array $user = null, $by = 'system')
    {
        $gid = (string)($loan['groupId'] ?? '');
        $uid = (string)($loan['borrowerId'] ?? '');
        if ($gid === '' || $uid === '' || Loans::isLoanCentre($loan)) {
            return null;
        }
        $name = trim(((string)($user['firstName'] ?? '')) . ' ' . ((string)($user['lastName'] ?? '')));
        $entry = ['tontineId' => $gid, 'tontineName' => (string)($loan['groupName'] ?? ''), 'userId' => $uid, 'displayName' => $name,
            'loanId' => (string)($loan['id'] ?? ''), 'regionId' => (string)($loan['regionId'] ?? ''), 'reason' => 'loan_defaulted',
            'since' => Value::serverTimestamp(), 'by' => (string)$by];
        $t->set('tontine_blacklist/' . self::docId($gid, $uid), $entry);
        Audit::add($t, 'loan.blacklist_add', 'tontine_blacklist', self::docId($gid, $uid), null, ['loanId' => $entry['loanId'], 'tontineId' => $gid]);
        return $entry;
    }

    /** Every entry: [['id' => …, 'data' => …], …] (newest first). */
    public function all($limit = 2000)
    {
        $rows = $this->db->query('tontine_blacklist', [], [], $limit);
        usort($rows, function ($a, $b) {
            $x = $a['data']['since'] ?? null;
            $y = $b['data']['since'] ?? null;
            return ($y instanceof \DateTimeInterface ? $y->getTimestamp() : 0) <=> ($x instanceof \DateTimeInterface ? $x->getTimestamp() : 0);
        });
        return $rows;
    }

    /** Why an entry may come off: '' while the debt is still owed. */
    public static function repaidState(array $loan = null, array $guarantorDebt = null)
    {
        if (!$loan) {
            return 'loan_missing';
        }
        $repaid = ($loan['status'] ?? '') === 'repaid' || (isset($loan['outstandingAmount']) && is_numeric($loan['outstandingAmount']) && (int)$loan['outstandingAmount'] <= 0
            && (int)($loan['repaidAmount'] ?? 0) > 0);
        if (!$repaid) {
            return '';
        }
        if ($guarantorDebt && ($guarantorDebt['status'] ?? '') === 'owed') {
            return '';   // F35: the guarantor paid; the borrower still owes them
        }
        return 'repaid';
    }

    /** The daily sweep: entries whose debt is repaid come off. Returns the ids lifted. */
    public function sweep()
    {
        $lifted = [];
        foreach ($this->all() as $row) {
            $loanId = (string)($row['data']['loanId'] ?? '');
            if ($loanId === '') {
                continue;
            }
            $loan = $this->db->get('loan_applications/' . $loanId);
            $debt = $this->db->get('loan_guarantor_debts/' . $loanId);
            $why = self::repaidState($loan ? $loan['data'] : null, $debt ? $debt['data'] : null);
            if ($why !== 'repaid') {
                continue;
            }
            $this->db->batch([
                $this->db->write('delete', 'tontine_blacklist/' . $row['id'], []),
                Audit::write($this->db, 'job.blacklist_lift', 'tontine_blacklist', $row['id'], ['loanId' => $loanId], null, 'Debt repaid'),
            ]);
            $lifted[] = $row['id'];
        }
        return $lifted;
    }

    /** An admin lifts an entry (a documented decision). */
    public function lift($id, $reason)
    {
        $reason = trim((string)$reason);
        if ($reason === '') {
            throw new FinanceException('invalid', 'Give the reason.');
        }
        if (!preg_match('/^[A-Za-z0-9_-]+$/', (string)$id)) {
            throw new FinanceException('missing', 'This entry no longer exists.');
        }
        $doc = $this->db->get('tontine_blacklist/' . $id);
        if (!$doc) {
            throw new FinanceException('missing', 'This entry no longer exists.');
        }
        $this->db->batch([
            $this->db->write('delete', 'tontine_blacklist/' . $id, []),
            Audit::write($this->db, 'loan.blacklist_lift', 'tontine_blacklist', $id, ['loanId' => $doc['data']['loanId'] ?? '', 'userId' => $doc['data']['userId'] ?? ''], null, $reason),
        ]);
        return $doc['data'];
    }
}
