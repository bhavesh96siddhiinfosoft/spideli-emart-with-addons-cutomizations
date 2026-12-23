<?php

namespace App\Finance;

use Illuminate\Support\Facades\Auth;

/**
 * Phase C decisions for member loans (spec 6.9). Each is one Firestore
 * transaction with its audit entry; refunds reverse the lenders' postings,
 * lender payouts and the rounding sweep post from the loan account.
 */
class Loans
{
    private $db;
    private $ledger;
    private $offers = [];   // loan id => its public copy exists (read with the loan)

    public function __construct(Firestore $db = null)
    {
        $this->db = $db ?: app(Firestore::class);
        $this->ledger = new Ledger();
    }

    private function admin()
    {
        return 'admin:' . Auth::id();
    }

    private function loan(Transaction $t, $loanId, array $statuses)
    {
        $snap = $t->get('loan_applications/' . $loanId);
        if (!$snap) {
            throw new FinanceException('missing', 'This loan no longer exists.');
        }
        $l = $snap['data'] + ['id' => $loanId];
        $this->offers[$loanId] = (bool)$t->get('loan_offers/' . $loanId);
        if ($statuses && !in_array($l['status'] ?? '', $statuses, true)) {
            throw new FinanceException('state_changed', 'This loan is now "' . ($l['status'] ?? '?') . '": refresh the page.');
        }
        return $l;
    }

    private function setStatus(Transaction $t, array $l, $status, array $extra, $action, $reason = '')
    {
        if (($l['status'] ?? '') === 'voting' && $status !== 'voting') {
            $extra['voterAssessment'] = Value::delete();   // F49: the members see it only while they vote
        }
        $t->update('loan_applications/' . $l['id'], ['status' => $status, 'updatedAt' => Value::serverTimestamp()] + $extra);
        // F25: the anonymous copy lenders see (loan_offers, written by the app) follows the panel's decisions.
        if (!empty($this->offers[$l['id']])) {
            $t->update('loan_offers/' . $l['id'], ['status' => $status, 'updatedAt' => Value::serverTimestamp()]
                + array_intersect_key($extra, ['votingEndsAt' => 1, 'publishedAt' => 1]));
        }
        Audit::add($t, $action, 'loan_applications', $l['id'], ['status' => $l['status'] ?? null], ['status' => $status] + array_filter($extra, 'is_scalar'), $reason);
    }

    /* ================================================================ review */

    public function startReview($loanId)
    {
        return $this->db->transaction(function (Transaction $t) use ($loanId) {
            $l = $this->loan($t, $loanId, ['submitted']);
            $this->setStatus($t, $l, 'under_review', [], 'loan.start_review');
            return $l;
        });
    }

    /** Rejects before any money moved (submitted, under_review or voting). */
    public function reject($loanId, $reason)
    {
        self::needReason($reason);
        return $this->db->transaction(function (Transaction $t) use ($loanId, $reason) {
            $l = $this->loan($t, $loanId, ['submitted', 'under_review', 'voting']);
            $this->setStatus($t, $l, 'rejected', ['reason' => $reason], 'loan.reject', $reason);
            return $l;
        });
    }

    /** A Loan Centre request: open to every lender, of no group (visibility "public", no groupId). */
    public static function isLoanCentre(array $l)
    {
        return ($l['visibility'] ?? '') === 'public' || ((string)($l['groupId'] ?? '') === '' && ($l['visibility'] ?? '') !== 'group');
    }

    /** F25: why a Loan Centre request cannot be approved yet, or null. */
    public static function loanCentreProblem(array $l)
    {
        $g = (array)($l['guarantor'] ?? []);
        if (empty($g['userId'])) {
            return 'This loan has no guarantor.';
        }
        if (($g['status'] ?? '') !== 'accepted') {
            return 'The guarantor has not accepted yet.';
        }
        return null;
    }

    /**
     * F38 (client, 4 Dec): the terms the borrower chose in the app, or null for a loan on the region's fixed terms.
     * ['installments' => int, 'finalDate' => DateTimeInterface|null, 'interest' => float|null]
     */
    public static function borrowerTerms(array $l)
    {
        if (($l['termsChosenByBorrower'] ?? false) !== true) {
            return null;
        }
        return [
            'installments' => (int)($l['installmentCount'] ?? 0),
            'finalDate' => ($l['finalRepaymentDate'] ?? null) instanceof \DateTimeInterface ? $l['finalRepaymentDate'] : null,
            'interest' => is_numeric($l['interestPercent'] ?? null) ? (float)$l['interestPercent'] : null,
            'type' => self::interestType($l),   // F73
            'duration' => self::durationChoice($l),
        ];
    }

    /** F73: how the borrower's rate is charged: "per_duration" (a year, over the days; every older loan) or "one_time" (once on the amount). */
    public static function interestType(array $l)
    {
        return ($l['interestType'] ?? '') === 'one_time' ? 'one_time' : 'per_duration';
    }

    /** F73: the duration the borrower picked: a number of months, "custom" (a date on the calendar), or null (older requests: a date). */
    public static function durationChoice(array $l)
    {
        $v = $l['durationChoice'] ?? null;
        if ($v === 'custom') {
            return 'custom';
        }
        return is_numeric($v) && (int)$v == $v && (int)$v > 0 ? (int)$v : null;
    }

    /** F73: "20 % a year" or "20 % once". */
    public static function interestText($percent, $type)
    {
        return self::pct($percent) . ($type === 'one_time' ? ' once' : ' a year');
    }

    /**
     * F38: why the borrower's own terms cannot be approved, against the region's limits now (an empty list = they can).
     * The app checks the same limits; this is the panel's check, as anyone can write a request.
     */
    public static function borrowerTermsProblems(array $l, array $lending, \DateTimeInterface $now)
    {
        $t = self::borrowerTerms($l);
        if ($t === null) {
            return [];
        }
        $bt = (array)($lending['borrowerTerms'] ?? []);
        $p = [];
        if (($bt['enabled'] ?? false) !== true) {
            $p[] = 'This region does not let borrowers choose their terms now (Finance settings > Member loans > Terms chosen by the borrower).';
        }
        // F73: the interest type must be offered; each type has its own limits.
        $types = array_values(array_intersect(['per_duration', 'one_time'], (array)($bt['interestTypes'] ?? []))) ?: ['per_duration'];
        $oneTime = $t['type'] === 'one_time';
        if (!in_array($t['type'], $types, true)) {
            $p[] = 'This region does not offer ' . ($oneTime ? 'interest charged once on the amount' : 'interest counted a year') . ' (Finance settings > Member loans > Interest types offered).';
        }
        $lo = is_numeric($bt[$oneTime ? 'minOneTimePercent' : 'minInterestPercent'] ?? null) ? (float)$bt[$oneTime ? 'minOneTimePercent' : 'minInterestPercent'] : 0.0;
        $hi = is_numeric($bt[$oneTime ? 'maxOneTimePercent' : 'maxInterestPercent'] ?? null) ? (float)$bt[$oneTime ? 'maxOneTimePercent' : 'maxInterestPercent'] : null;
        if ($t['interest'] === null || $t['interest'] < 0) {
            $p[] = 'The request has no interest rate.';
        } elseif ($t['interest'] < $lo || ($hi !== null && $t['interest'] > $hi)) {
            $p[] = 'The interest rate (' . self::interestText($t['interest'], $t['type']) . ') is outside the region\'s limits (' . self::pct($lo) . ' to ' . ($hi === null ? '?' : self::pct($hi)) . ').';
        }
        // F73: a duration from the region's list, or a custom date when allowed.
        $offered = array_map('intval', (array)($bt['durationMonths'] ?? []));
        if (is_int($t['duration'])) {
            if ($offered && !in_array($t['duration'], $offered, true)) {
                $p[] = 'The duration (' . $t['duration'] . ' month(s)) is not one the region offers (' . implode(', ', $offered) . ').';
            }
        } elseif (($bt['durationsOnly'] ?? false) === true) {
            $p[] = 'This region does not allow a custom repayment date; the borrower must pick one of its durations.';
        }
        $most = is_numeric($bt['maxInstallments'] ?? null) ? (int)$bt['maxInstallments'] : 12;
        if ($t['installments'] < 1 || $t['installments'] > $most) {
            $p[] = 'The number of instalments (' . $t['installments'] . ') must be from 1 to ' . $most . '.';
        }
        $months = is_numeric($bt['maxMonths'] ?? null) ? (int)$bt['maxMonths'] : 12;
        $gap = is_numeric($bt['minDaysBetween'] ?? null) ? max(1, (int)$bt['minDaysBetween']) : 7;
        if ($t['finalDate'] === null) {
            $p[] = 'The request has no last repayment date.';
        } else {
            $asked = ($l['createdAt'] ?? null) instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($l['createdAt']) : \DateTimeImmutable::createFromInterface($now);
            if ($t['finalDate'] > $asked->modify('+' . $months . ' months')) {
                $p[] = 'The last repayment date is more than ' . $months . ' month(s) after the request.';
            }
            if (is_int($t['duration']) && $t['finalDate'] > $asked->modify('+' . $t['duration'] . ' months')->modify('+1 day')) {   // F73
                $p[] = 'The last repayment date is later than the ' . $t['duration'] . ' month(s) chosen.';
            }
            $need = max(1, $t['installments']) * $gap;
            $left = (int)floor(($t['finalDate']->getTimestamp() - $now->getTimestamp()) / 86400);
            if ($left < $need) {
                $p[] = 'Too little time left: ' . max(1, $t['installments']) . ' instalment(s) need ' . $need . ' days (' . $gap . ' days apart), and the last repayment date is in ' . max(0, $left) . ' day(s).';
            }
        }
        return $p;
    }

    private static function pct($v)
    {
        return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.') . ' %';
    }

    /**
     * F25 (client): a Loan Centre request has no group vote; the guarantor's
     * consent and the admin's review replace it. Approving it opens it for
     * funding and publishes it in the Loan Centre (its loan_offers copy).
     */
    public function approvePublic($loanId)
    {
        return $this->db->transaction(function (Transaction $t) use ($loanId) {
            $l = $this->loan($t, $loanId, ['under_review']);
            if (!self::isLoanCentre($l)) {
                throw new FinanceException('not_loan_centre', 'This loan belongs to a group: its members vote on it.');
            }
            if ($problem = self::loanCentreProblem($l)) {
                throw new FinanceException('guarantor', $problem);
            }
            $this->setStatus($t, $l, 'funding', ['approvedBy' => $this->admin(), 'approvedAt' => Value::serverTimestamp(), 'publishedAt' => Value::serverTimestamp()], 'loan.approve_public');
            if (empty($this->offers[$loanId])) {   // the app writes it with the request; without it nobody would see the loan
                $offer = ['loanId' => $loanId, 'visibility' => 'public', 'groupId' => '', 'status' => 'funding', 'scoreBand' => (string)($l['fees']['riskBand'] ?? ''), 'votingEndsAt' => null,
                    'publishedAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp()];
                foreach (['amount', 'currency', 'durationMonths', 'repaymentFrequency', 'interestPercent', 'purpose', 'fundedAmount', 'createdAt'] as $k) {
                    $offer[$k] = $l[$k] ?? null;
                }
                foreach (['termsChosenByBorrower', 'installmentCount', 'finalRepaymentDate', 'interestType', 'durationChoice'] as $k) {   // F38 / F73: the lenders see the borrower's terms
                    if (array_key_exists($k, $l)) {
                        $offer[$k] = $l[$k];
                    }
                }
                $t->create('loan_offers/' . $loanId, $offer);
            }
            return $l;
        });
    }

    /**
     * F49 (client, 7 Dec 2026): what the group's voters see of the borrower's credit assessment before voting - the score,
     * the band and the reasons (label, positive / negative), never the detail lines. From the assessment saved in the review
     * (source "review"), else the borrower's credit score (source "score"); null when there is neither.
     */
    public static function voterView(?array $assessment = null, ?array $score = null)
    {
        [$source, $d] = $assessment && isset($assessment['score']) ? ['review', $assessment] : ($score && isset($score['score']) ? ['score', $score] : [null, null]);
        if (!$source) {
            return null;
        }
        $factors = [];
        foreach ((array)($d['factors'] ?? []) as $f) {
            $label = trim((string)($f['label'] ?? ''));
            if ($label !== '') {
                $factors[] = ['label' => $label, 'impact' => ($f['impact'] ?? '') === 'negative' ? 'negative' : 'positive'];
            }
        }
        $view = ['score' => (int)$d['score'], 'band' => trim((string)($d['band'] ?? '')) ?: CreditScores::band((int)$d['score']), 'factors' => $factors, 'source' => $source];
        $at = $d['assessedAt'] ?? ($d['updatedAt'] ?? null);
        if ($at instanceof \DateTimeInterface || $at instanceof Value) {
            $view['assessedAt'] = $at;
        }
        return $view;
    }

    /** F49: the voter view of a loan's borrower, read in the transaction. */
    private function voterAssessment(Transaction $t, array $l)
    {
        $a = $t->get('credit_assessments/' . $l['id']);
        $s = $t->get('credit_scores/' . ($l['borrowerId'] ?? ''));
        return self::voterView($a ? $a['data'] : null, $s ? $s['data'] : null);
    }

    /**
     * Opens the vote for $hours. The eligible voters are those still active
     * members of the group (minus the borrower); there must be at least one.
     * F49: the vote carries the borrower's credit assessment (voterAssessment); no assessment, no vote.
     */
    public function openVote($loanId, $hours)
    {
        $hours = (int)$hours;
        if ($hours < 1) {
            throw new FinanceException('invalid', 'The region\'s lending settings have no vote duration (voting.durationHours).');
        }
        return $this->db->transaction(function (Transaction $t) use ($loanId, $hours) {
            $l = $this->loan($t, $loanId, ['under_review']);
            if (self::isLoanCentre($l) || (string)($l['groupId'] ?? '') === '') {   // F25: no group, so nobody to vote
                throw new FinanceException('no_group', 'A Loan Centre request has no group vote: approve it instead.');
            }
            $group = $t->get('tontines/' . $l['groupId']);
            $members = $group ? (array)($group['data']['memberIds'] ?? []) : [];
            $voters = array_values(array_filter((array)($l['eligibleVoterIds'] ?? []), function ($v) use ($members, $l) {
                return in_array($v, $members, true) && $v !== ($l['borrowerId'] ?? '');
            }));
            if (!$voters) {
                throw new FinanceException('loan_no_voters', 'No eligible voter is still a member of the group.');
            }
            $view = $this->voterAssessment($t, $l);   // F49
            if (!$view) {
                throw new FinanceException('no_assessment', 'Save a credit assessment first: the group members see it before they vote.');
            }
            $ends = (new \DateTimeImmutable())->modify('+' . $hours . ' hours');
            $this->setStatus($t, $l, 'voting', ['votingEndsAt' => Value::timestamp($ends), 'eligibleVoterIds' => $voters, 'voterAssessment' => $view], 'loan.open_vote');
            return array_merge($l, ['eligibleVoterIds' => $voters]);
        });
    }

    /**
     * The vote result (customer spec 6.9): passes when
     * cast×100 ≥ eligible×quorum and yes×100 ≥ cast×approval (both default 101).
     */
    public static function votePasses(array $l, array $lending)
    {
        $eligible = count((array)($l['eligibleVoterIds'] ?? []));
        $yes = (int)($l['votes']['yes'] ?? 0);
        $cast = $yes + (int)($l['votes']['no'] ?? 0);
        $quorum = (int)($lending['voting']['quorumPercent'] ?? 101);
        $approval = (int)($lending['voting']['approvalPercent'] ?? 101);
        return $eligible > 0 && $cast * 100 >= $eligible * $quorum && $yes * 100 >= $cast * $approval;
    }

    /** Closes a vote past votingEndsAt that nobody closed. Returns the new status. */
    public function closeVote($loanId, array $lending)
    {
        return $this->db->transaction(function (Transaction $t) use ($loanId, $lending) {
            $l = $this->loan($t, $loanId, ['voting']);
            $ends = $l['votingEndsAt'] ?? null;
            if (!$ends instanceof \DateTimeInterface || $ends > new \DateTimeImmutable()) {
                throw new FinanceException('invalid_state', 'The vote is still open.');
            }
            $pass = self::votePasses($l, $lending);
            $extra = ['votingClosedAt' => Value::serverTimestamp()];
            if (!$pass) {
                $extra['reason'] = 'vote';
            }
            $this->setStatus($t, $l, $pass ? 'funding' : 'rejected', $extra, 'loan.close_vote');
            return ['loan' => $l, 'status' => $pass ? 'funding' : 'rejected'];
        });
    }

    public function markDefault($loanId, $reason)
    {
        self::needReason($reason);
        $loan = $this->db->transaction(function (Transaction $t) use ($loanId, $reason) {
            $l = $this->loan($t, $loanId, ['active', 'overdue']);
            $u = $t->get('users/' . $l['borrowerId']);
            $this->setStatus($t, $l, 'defaulted', ['reason' => $reason], 'loan.default', $reason);
            // After a documented review: the borrower is kept out of new loans.
            if ($u && empty($u['data']['financeRestriction'])) {
                $t->update('users/' . $l['borrowerId'], ['financeRestriction' => ['status' => 'restricted', 'reason' => 'Loan defaulted: ' . $reason,
                    'since' => Value::serverTimestamp(), 'scopes' => ['loans'], 'by' => $this->admin()]]);
            }
            Blacklist::add($t, $l, $u ? $u['data'] : null, $this->admin());   // F24: blacklisted in its tontine until repaid
            return $l;
        });
        (new CreditScores($this->db))->refresh($loan['borrowerId'] ?? '');
        return $loan;
    }

    /* ============================================== the guarantor pays (F35) */

    /**
     * F35: the overdue instalments the guarantor must pay now: unpaid, late,
     * and due at least $afterDays days ago. [number => what is unpaid].
     */
    public static function guarantorDue(array $installments, \DateTimeInterface $now, $afterDays)
    {
        $out = [];
        foreach ($installments as $it) {
            $due = $it['dueDate'] ?? null;
            $left = (int)($it['amountDue'] ?? $it['amount'] ?? 0) - (int)($it['paidAmount'] ?? 0);
            if (($it['status'] ?? '') === 'overdue' && $left > 0 && $due instanceof \DateTimeInterface
                && $now->getTimestamp() >= $due->getTimestamp() + max(0, (int)$afterDays) * 86400) {
                $out[(int)($it['number'] ?? 0)] = $left;
            }
        }
        return $out;
    }

    /** F35: the guarantor who accepted, when they can be charged; else null. */
    public static function chargeableGuarantor(array $l)
    {
        $g = (array)($l['guarantor'] ?? []);
        $uid = (string)($g['userId'] ?? '');
        return ($g['status'] ?? '') === 'accepted' && preg_match('/^[A-Za-z0-9_-]{4,128}$/', $uid) && $uid !== (string)($l['borrowerId'] ?? '') ? $uid : null;
    }

    /**
     * F35 (client): the borrower has not paid: the overdue instalments are
     * taken from the guarantor's Finance wallet, as much as it holds, as a
     * repayment of the loan (the lenders are paid back as usual). The
     * borrower then owes it to the guarantor (loan_guarantor_debts/{loanId})
     * and is kept out of new loans. One transaction. Null when nothing is due;
     * ['result' => 'empty'] when the wallet holds nothing; else 'charged'.
     */
    public function chargeGuarantor($loanId, \DateTimeInterface $now, $afterDays, $by = 'job')
    {
        return $this->db->transaction(function (Transaction $t) use ($loanId, $now, $afterDays, $by) {
            $snap = $t->get('loan_applications/' . $loanId);
            $l = $snap ? $snap['data'] : [];
            $gid = self::chargeableGuarantor($l);
            if (!$snap || !empty($l['demo']) || !in_array($l['status'] ?? '', ['active', 'overdue'], true) || !$gid) {
                return null;
            }
            $sched = $t->get('loan_schedules/' . $loanId);
            $items = $sched ? array_values((array)($sched['data']['installments'] ?? [])) : [];
            $due = array_sum(self::guarantorDue($items, $now, $afterDays));
            $outstanding = (int)($l['outstandingAmount'] ?? 0);
            if ($due <= 0 || $outstanding <= 0) {
                return null;
            }
            $cur = (string)($l['currency'] ?? '');
            $walletId = $this->ledger->walletIdFor($t, $gid, $cur);
            $wallet = $t->get('financial_accounts/' . $walletId);
            $balance = $wallet && ($wallet['data']['status'] ?? '') === 'active' && ($wallet['data']['currency'] ?? '') === $cur && ($wallet['data']['kind'] ?? 'wallet') === 'wallet'
                ? max(0, (int)($wallet['data']['balance'] ?? 0)) : 0;
            $take = min($due, $balance, $outstanding);
            $out = ['loan' => $l + ['id' => $loanId], 'guarantorId' => $gid, 'due' => $due, 'currency' => $cur];
            if ($take <= 0) {
                return ['result' => 'empty', 'amount' => 0] + $out;
            }
            $debtSnap = $t->get('loan_guarantor_debts/' . $loanId);
            $borrower = $t->get('users/' . ($l['borrowerId'] ?? '_'));

            $state = Ledger::newState();
            $plan = $this->ledger->plan($t, $state, 'loan_repayment', $cur, $walletId, 'loan_' . $loanId, $take, 0,
                [$gid, (string)($l['borrowerId'] ?? '')], ['kind' => 'loan_guarantor_debts', 'id' => $loanId], 'Guarantor payment of a late loan instalment');
            $tx = $this->ledger->write($t, $state, $plan, $by === 'job' ? 'job' : Auth::id());

            // the instalments, oldest first, as a repayment does
            usort($items, function ($a, $b) { return (int)($a['number'] ?? 0) <=> (int)($b['number'] ?? 0); });
            $left = $take;
            foreach ($items as $i => $it) {
                $unpaid = (int)($it['amountDue'] ?? $it['amount'] ?? 0) - (int)($it['paidAmount'] ?? 0);
                if ($left <= 0 || $unpaid <= 0) {
                    continue;
                }
                $pay = min($left, $unpaid);
                $left -= $pay;
                $items[$i]['paidAmount'] = (int)($it['paidAmount'] ?? 0) + $pay;
                $items[$i]['status'] = $pay === $unpaid ? 'paid' : (($it['status'] ?? '') === 'overdue' ? 'overdue' : 'partially_paid');
            }
            $t->update('loan_schedules/' . $loanId, ['installments' => $items, 'updatedAt' => Value::serverTimestamp()]);

            $key = 'guarantor-' . $tx['txId'];
            $t->create('loan_repayments/' . $loanId . '_' . $key, ['id' => $loanId . '_' . $key, 'loanId' => $loanId, 'borrowerId' => (string)($l['borrowerId'] ?? ''),
                'payerId' => $gid, 'amount' => $take, 'currency' => $cur, 'status' => 'succeeded', 'funding' => 'guarantor', 'reference' => $tx['reference'], 'txId' => $tx['txId'],
                'requestKey' => $key, 'createdAt' => Value::serverTimestamp()]);

            $left = $outstanding - $take;
            $stillLate = (bool)array_filter($items, function ($it) { return ($it['status'] ?? '') === 'overdue'; });
            $changes = ['outstandingAmount' => Value::increment(-$take), 'repaidAmount' => Value::increment($take), 'guarantorPaidAmount' => Value::increment($take), 'updatedAt' => Value::serverTimestamp()];
            if ($left <= 0) {
                $changes += ['status' => 'repaid', 'repaidAt' => Value::serverTimestamp()];
            } elseif (!$stillLate && ($l['status'] ?? '') === 'overdue') {
                $changes['status'] = 'active';
            }
            $t->update('loan_applications/' . $loanId, $changes);

            $debt = $debtSnap ? $debtSnap['data'] : [];
            $owed = (int)($debt['amount'] ?? 0) + $take;
            $t->set('loan_guarantor_debts/' . $loanId, ['id' => $loanId, 'loanId' => $loanId, 'borrowerId' => (string)($l['borrowerId'] ?? ''), 'guarantorId' => $gid,
                'regionId' => (string)($l['regionId'] ?? ''), 'currency' => $cur, 'amount' => $owed, 'repaidAmount' => (int)($debt['repaidAmount'] ?? 0),
                'status' => $owed > (int)($debt['repaidAmount'] ?? 0) ? 'owed' : 'repaid', 'lastTxId' => $tx['txId'], 'lastChargedAt' => Value::serverTimestamp(),
                'createdAt' => $debt['createdAt'] ?? Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp()]);

            // the borrower is kept out of new loans until they pay their guarantor back
            if ($borrower && empty($borrower['data']['financeRestriction'])) {
                $t->update('users/' . $l['borrowerId'], ['financeRestriction' => ['status' => 'restricted', 'reason' => 'Their guarantor paid a late loan instalment',
                    'since' => Value::serverTimestamp(), 'scopes' => ['loans'], 'by' => 'system', 'source' => 'guarantor_paid', 'loanId' => $loanId]]);
            }
            Audit::add($t, 'loan.guarantor_charge', 'loan_applications', $loanId, ['outstanding' => $outstanding],
                ['taken' => $take, 'due' => $due, 'guarantor' => $gid, 'txId' => $tx['txId'], 'by' => $by]);
            return ['result' => 'charged', 'amount' => $take, 'remaining' => $due - $take, 'outstanding' => max(0, $left), 'owed' => $owed - (int)($debt['repaidAmount'] ?? 0), 'txId' => $tx['txId']] + $out;
        });
    }

    /* =========================================================== credit score */

    public function saveAssessment($loanId, $score, $band, array $factors)
    {
        $score = (int)$score;
        if ($score < 300 || $score > 850 || trim((string)$band) === '') {
            throw new FinanceException('invalid', 'The score is 300 - 850 and needs a band.');
        }
        $factors = array_values(array_filter(array_map(function ($f) {
            $label = trim((string)($f['label'] ?? ''));
            return $label === '' ? null : ['label' => $label, 'impact' => ($f['impact'] ?? '') === 'negative' ? 'negative' : 'positive', 'detail' => trim((string)($f['detail'] ?? ''))];
        }, $factors)));
        return $this->db->transaction(function (Transaction $t) use ($loanId, $score, $band, $factors) {
            $l = $this->loan($t, $loanId, []);
            $old = $t->get('credit_assessments/' . $loanId);
            $doc = ['loanId' => $loanId, 'borrowerId' => $l['borrowerId'], 'score' => $score, 'band' => trim($band), 'factors' => $factors, 'assessedAt' => Value::serverTimestamp()];
            $t->set('credit_assessments/' . $loanId, $doc);
            if (($l['status'] ?? '') === 'voting') {   // F49: during the vote, the members see the new assessment
                $t->update('loan_applications/' . $loanId, ['voterAssessment' => self::voterView(['assessedAt' => new \DateTimeImmutable()] + $doc), 'updatedAt' => Value::serverTimestamp()]);
            }
            Audit::add($t, 'loan.credit_assessment', 'credit_assessments', $loanId, $old ? ['score' => $old['data']['score'] ?? null] : null, ['score' => $score, 'band' => $band]);
        });
    }

    /**
     * A suggested assessment: the borrower's member credit score (CreditScores),
     * computed now from their contributions, repayments, lending and identity,
     * in plain words the borrower can read. The admin edits it before saving.
     */
    public function suggest(array $loan)
    {
        $r = (new CreditScores($this->db))->compute($loan['borrowerId'] ?? '');
        return ['score' => $r['score'], 'band' => $r['band'], 'factors' => $r['factors']];
    }

    /* ================================================================= money */

    /**
     * Refunds a stuck loan (funding, or agreement_pending never accepted):
     * every succeeded funding is reversed (loan account → lender wallet) and
     * marked refunded; the loan is cancelled. The loan account ends at 0.
     * Returns the fundings refunded.
     */
    public function refundStuck($loanId, $reason)
    {
        self::needReason($reason);
        return $this->db->transaction(function (Transaction $t) use ($loanId, $reason) {
            $l = $this->loan($t, $loanId, ['funding', 'agreement_pending']);
            $fundings = array_values(array_filter($t->query('loan_fundings', [['loanId', '==', $loanId]]), function ($f) {
                return ($f['data']['status'] ?? '') === 'succeeded';
            }));
            $state = Ledger::newState();
            $plans = [];
            $snapshots = [];
            foreach ($fundings as $f) {
                $txId = $f['data']['txId'] ?? '';
                $tx = $txId !== '' ? $t->get('ledger_transactions/' . $txId) : null;
                if (!$tx || !Ledger::isWellFormed($tx['data']) || ($tx['data']['status'] ?? '') === 'reversed') {
                    throw new FinanceException('not_reversible', 'The funding ' . $f['id'] . ' has no reversible posting.');
                }
                $snapshots[$f['id']] = $tx['data'];
            }
            // Plan every reversal (all reads) before writing any.
            foreach ($fundings as $f) {
                $o = $snapshots[$f['id']];
                $plans[$f['id']] = $this->ledger->plan($t, $state, 'reversal', $o['currency'], $o['lines'][1]['accountId'], $o['lines'][0]['accountId'],
                    $o['lines'][1]['amount'], 0, $o['userIds'] ?? [], $o['source'] ?? ['kind' => 'loan_fundings', 'id' => $f['id']], 'Loan refunded: ' . $reason, $o['id']);
            }
            $pool = $state['accounts']['loan_' . $loanId]['balance'] ?? null;
            if ($fundings && $pool !== 0) {
                throw new FinanceException('invalid_state', 'The loan account would not end at 0 (' . var_export($pool, true) . ').');
            }
            foreach ($fundings as $f) {
                $w = $this->ledger->write($t, $state, $plans[$f['id']], Auth::id());
                $t->update('ledger_transactions/' . $snapshots[$f['id']]['id'], ['status' => 'reversed', 'reversedBy' => [$w['txId']], 'reversedAt' => Value::serverTimestamp()]);
                $t->update('loan_fundings/' . $f['id'], ['status' => 'refunded', 'updatedAt' => Value::serverTimestamp()]);
            }
            $this->setStatus($t, $l, 'cancelled', ['reason' => $reason, 'cancelledAt' => Value::serverTimestamp()], 'loan.refund_stuck', $reason);
            return ['loan' => $l, 'fundings' => array_map(function ($f) { return $f['data']; }, $fundings)];
        });
    }

    /**
     * Pays every lender what they are owed so far: per funding,
     * floor(repaidAmount × funding.amount / loan.amount) − collected.
     * Returns [lenderId => amount paid].
     */
    public function payLenders($loanId)
    {
        return $this->db->transaction(function (Transaction $t) use ($loanId) {
            $l = $this->loan($t, $loanId, ['active', 'overdue', 'repaid']);
            $cur = $l['currency'] ?? '';
            $principal = (int)($l['amount'] ?? 0);
            $repaid = (int)($l['repaidAmount'] ?? 0);
            if ($principal <= 0 || $repaid <= 0) {
                throw new FinanceException('nothing_to_collect', 'Nothing has been repaid yet.');
            }
            $fundings = array_values(array_filter($t->query('loan_fundings', [['loanId', '==', $loanId]]), function ($f) {
                return ($f['data']['status'] ?? '') === 'succeeded';
            }));
            /* F18: the loan's own rates (none on loans created before F18). What
             * the repayments covered (late fees, interest, principal) decides
             * Spideli's commission on the interest and its share of late fees. */
            $fees = (array)($l['fees'] ?? []);
            $sched = $t->get('loan_schedules/' . $loanId);
            $covered = LoanFees::covered($sched ? (array)($sched['data']['installments'] ?? []) : [], $repaid);
            $due = [];
            $parts = [];
            foreach ($fundings as $f) {
                $p = LoanFees::dueNow($f['data'], $principal, $repaid, $covered, $fees);
                if ($p['net'] + $p['commission'] + $p['lateFee'] > 0) {
                    $due[$f['id']] = $p['net'];
                    $parts[$f['id']] = $p;
                }
            }
            if (!$due) {
                throw new FinanceException('nothing_to_collect', 'Every lender has collected their share.');
            }
            $wallets = [];
            foreach ($fundings as $f) {
                if (isset($due[$f['id']])) {
                    $wallets[$f['id']] = $this->ledger->walletIdFor($t, $f['data']['lenderId'], $cur);
                }
            }
            $state = Ledger::newState();
            $plans = [];
            $platform = Ledger::platformId($cur);
            foreach ($fundings as $f) {
                if (!isset($due[$f['id']])) {
                    continue;
                }
                $p = $parts[$f['id']];
                $lender = [$f['data']['lenderId']];
                $src = ['kind' => 'loan_fundings', 'id' => $f['id']];
                if ($p['net'] > 0) {
                    $plans[$f['id']][] = $this->ledger->plan($t, $state, 'loan_lender_payout', $cur, 'loan_' . $loanId, $wallets[$f['id']], $p['net'], 0,
                        $lender, $src, $p['commission'] > 0 ? 'Loan repayment share (after Spideli\'s commission on the interest)' : 'Loan repayment share');
                }
                // Each Spideli revenue line is its own posting, in the lender's history.
                if ($p['commission'] > 0) {
                    $plans[$f['id']][] = $this->ledger->plan($t, $state, 'loan_interest_commission', $cur, 'loan_' . $loanId, $platform, $p['commission'], 0,
                        $lender, $src, 'Spideli commission on the loan interest (' . ($fees['lenderCommissionPercent'] ?? 0) . ' %)');
                }
                if ($p['lateFee'] > 0) {
                    $plans[$f['id']][] = $this->ledger->plan($t, $state, 'loan_late_fee_share', $cur, 'loan_' . $loanId, $platform, $p['lateFee'], 0,
                        $lender, $src, 'Spideli share of the late fees (' . ($fees['lateFeePlatformSharePercent'] ?? 0) . ' %)');
                }
            }
            $paid = [];
            foreach ($fundings as $f) {
                if (isset($plans[$f['id']])) {
                    foreach ($plans[$f['id']] as $plan) {
                        $this->ledger->write($t, $state, $plan, Auth::id());
                    }
                    $p = $parts[$f['id']];
                    $changes = ['updatedAt' => Value::serverTimestamp()];
                    foreach (['collected' => 'net', 'commissionWithheld' => 'commission', 'lateFeeWithheld' => 'lateFee'] as $field => $k) {
                        if ($p[$k] > 0) {
                            $changes[$field] = Value::increment($p[$k]);
                        }
                    }
                    $t->update('loan_fundings/' . $f['id'], $changes);
                    $paid[$f['data']['lenderId']] = ($paid[$f['data']['lenderId']] ?? 0) + $p['net'];
                }
            }
            Audit::add($t, 'loan.pay_lenders', 'loan_applications', $loanId, null, ['paid' => $paid,
                'commission' => array_sum(array_column($parts, 'commission')), 'lateFee' => array_sum(array_column($parts, 'lateFee'))]);
            return ['loan' => $l, 'paid' => $paid];
        });
    }

    /** A repaid loan whose lenders all collected: the few units left go to the platform as a fee. */
    public function sweep($loanId)
    {
        return $this->db->transaction(function (Transaction $t) use ($loanId) {
            $l = $this->loan($t, $loanId, ['repaid']);
            $principal = (int)($l['amount'] ?? 0);
            $repaid = (int)($l['repaidAmount'] ?? 0);
            foreach ($t->query('loan_fundings', [['loanId', '==', $loanId]]) as $f) {
                if (($f['data']['status'] ?? '') === 'succeeded' && !LoanFees::settled($f['data'], $principal, $repaid)) {
                    throw new FinanceException('invalid_state', 'A lender has not collected their share yet: pay the lenders first.');
                }
            }
            $acc = $t->get('financial_accounts/loan_' . $loanId);
            $left = $acc ? (int)($acc['data']['balance'] ?? 0) : 0;
            if ($left <= 0) {
                throw new FinanceException('nothing_to_collect', 'The loan account is already empty.');
            }
            $cur = $l['currency'] ?? '';
            $state = Ledger::newState();
            $plan = $this->ledger->plan($t, $state, 'fee', $cur, 'loan_' . $loanId, Ledger::platformId($cur), $left, 0, [], ['kind' => 'loan_applications', 'id' => $loanId], 'Rounding left on a repaid loan');
            $w = $this->ledger->write($t, $state, $plan, Auth::id());
            Audit::add($t, 'loan.sweep', 'loan_applications', $loanId, ['balance' => $left], ['balance' => 0, 'txId' => $w['txId']]);
            return $left;
        });
    }

    private static function needReason($reason)
    {
        if (trim((string)$reason) === '') {
            throw new FinanceException('invalid', 'A reason is required.');
        }
    }
}
