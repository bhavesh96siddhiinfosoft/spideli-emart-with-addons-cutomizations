<?php

namespace App\Finance;

use Illuminate\Support\Facades\Auth;

/**
 * Phase C decisions for collective savings (spec 6.7) and tontines (6.8).
 * Each is one Firestore transaction: every read first (state, shares,
 * accounts), then the postings and the document updates, then the audit.
 */
class Groups
{
    private $db;
    private $ledger;

    public function __construct(Firestore $db = null)
    {
        $this->db = $db ?: app(Firestore::class);
        $this->ledger = new Ledger();
    }

    private function admin()
    {
        return 'admin:' . Auth::id();
    }

    private function get(Transaction $t, $path, $what)
    {
        $snap = $t->get($path);
        if (!$snap) {
            throw new FinanceException('missing', "This $what no longer exists.");
        }
        return $snap['data'] + ['id' => $snap['id']];
    }

    /* ==================================================== collective savings */

    /**
     * A member's share of a goal: Σ their succeeded contributions − Σ their
     * completed withdrawals (spec 6.7).
     */
    private function share(Transaction $t, $goalId, $uid)
    {
        $in = 0;
        foreach ($t->query('savings_contributions', [['goalId', '==', $goalId], ['userId', '==', $uid]]) as $c) {
            if (($c['data']['status'] ?? '') === 'succeeded') {
                $in += (int)($c['data']['amount'] ?? 0);
            }
        }
        $out = 0;
        foreach ($t->query('savings_withdrawals', [['goalId', '==', $goalId], ['userId', '==', $uid]]) as $w) {
            if (($w['data']['status'] ?? '') === 'completed') {
                $out += (int)($w['data']['amount'] ?? 0);
            }
        }
        return max(0, $in - $out);
    }

    /** Pays a group member's withdrawal request: goal pool → their wallet, at most their own share. */
    /**
     * F84 (client, 24 Dec): the goal's commission for money leaving it at $at: a goal with a deadline and the deadline rates
     * copied on it takes "before" until the deadline and "after" from it; any other goal its single rate (F8).
     * Returns [percent, rule] with rule "before_deadline", "after_deadline" or "flat".
     */
    public static function savingsCommission(array $goal, \DateTimeInterface $at)
    {
        $deadline = $goal['deadline'] ?? null;
        $before = $goal['commissionBeforeDeadlinePercent'] ?? null;
        $after = $goal['commissionAfterDeadlinePercent'] ?? null;
        if ($deadline instanceof \DateTimeInterface && (is_numeric($before) || is_numeric($after))) {
            $flat = is_numeric($goal['commissionPercent'] ?? null) ? (float)$goal['commissionPercent'] : 0.0;
            if ($at < $deadline) {
                return [is_numeric($before) ? (float)$before : $flat, 'before_deadline'];
            }
            return [is_numeric($after) ? (float)$after : $flat, 'after_deadline'];
        }
        return [is_numeric($goal['commissionPercent'] ?? null) ? (float)$goal['commissionPercent'] : 0.0, 'flat'];
    }

    public function savingsWithdrawalPay($withdrawalId)
    {
        return $this->db->transaction(function (Transaction $t) use ($withdrawalId) {
            $w = $this->get($t, 'savings_withdrawals/' . $withdrawalId, 'withdrawal');
            if (($w['status'] ?? '') !== 'requested') {
                throw new FinanceException('state_changed', 'This withdrawal is now "' . ($w['status'] ?? '?') . '".');
            }
            $goal = $this->get($t, 'savings_goals/' . $w['goalId'], 'goal');
            if (($goal['status'] ?? '') !== 'active') {
                throw new FinanceException('invalid_state', 'The goal is not active.');
            }
            $amount = (int)($w['amount'] ?? 0);
            $cur = $goal['currency'] ?? ($w['currency'] ?? '');
            $share = $this->share($t, $goal['id'], $w['userId']);
            if ($amount <= 0 || $amount > $share) {
                throw new FinanceException('withdrawal_not_allowed', 'The member asks ' . Money::format($amount, $cur) . ' but their own share is ' . Money::format($share, $cur) . '.');
            }
            if ($amount > (int)($goal['savedAmount'] ?? 0)) {
                throw new FinanceException('insufficient_funds', 'The goal holds less than this amount.');
            }
            // F8: the goal's commission (none on goals created before it) goes to Spideli as the posting's fee.
            // F84: before / on or after the goal's deadline, when the goal has those rates.
            [$pct, $rule] = self::savingsCommission($goal, new \DateTimeImmutable());
            [$net, $commission] = self::commission($amount, $pct);
            $wallet = $this->ledger->walletIdFor($t, $w['userId'], $cur);
            $state = Ledger::newState();
            $plan = $this->ledger->plan($t, $state, 'savings_withdrawal', $cur, 'goal_' . $goal['id'], $wallet, $net, $commission,
                [$w['userId']], ['kind' => 'savings_withdrawals', 'id' => $withdrawalId], 'Savings withdrawal: ' . ($goal['name'] ?? ''));
            $tx = $this->ledger->write($t, $state, $plan, Auth::id());
            $t->update('savings_goals/' . $goal['id'], ['savedAmount' => Value::increment(-$amount), 'lastTxId' => $tx['txId'], 'updatedAt' => Value::serverTimestamp()]);
            // `amount` stays the amount taken from the member's share; paidAmount is what reached the wallet.
            $t->update('savings_withdrawals/' . $withdrawalId, ['status' => 'completed', 'txId' => $tx['txId'], 'paidAmount' => $net, 'commission' => $commission,
                'commissionPercent' => $pct, 'commissionRule' => $rule,   // F84
                'completedAt' => Value::serverTimestamp(), 'processedBy' => $this->admin()]);
            Audit::add($t, 'savings.withdrawal_pay', 'savings_withdrawals', $withdrawalId, ['status' => 'requested'], ['status' => 'completed', 'txId' => $tx['txId'], 'amount' => $amount]);
            return array_merge($w, ['goalName' => $goal['name'] ?? '', 'currency' => $cur]);
        });
    }

    public function savingsWithdrawalRefuse($withdrawalId, $reason)
    {
        self::needReason($reason);
        return $this->db->transaction(function (Transaction $t) use ($withdrawalId, $reason) {
            $w = $this->get($t, 'savings_withdrawals/' . $withdrawalId, 'withdrawal');
            if (($w['status'] ?? '') !== 'requested') {
                throw new FinanceException('state_changed', 'This withdrawal is now "' . ($w['status'] ?? '?') . '".');
            }
            // rejectionReason - never the member's own "reason".
            $t->update('savings_withdrawals/' . $withdrawalId, ['status' => 'rejected', 'rejectionReason' => $reason, 'processedBy' => $this->admin()]);
            Audit::add($t, 'savings.withdrawal_refuse', 'savings_withdrawals', $withdrawalId, ['status' => 'requested'], ['status' => 'rejected'], $reason);
            return $w;
        });
    }

    /**
     * Pays the whole pool out to the members and closes the goal: a requested
     * cancellation (final status "cancelled") or a goal paid out after its
     * target (final status "completed"). Each member gets their share, scaled
     * down pro rata when the pool holds less; the rounding remainder goes to
     * the owner. The pool ends at exactly 0.
     * Returns [memberId => amount paid].
     */
    public function savingsPayOut($goalId, $finalStatus)
    {
        if (!in_array($finalStatus, ['cancelled', 'completed'], true)) {
            throw new FinanceException('invalid', 'Unknown final status.');
        }
        return $this->db->transaction(function (Transaction $t) use ($goalId, $finalStatus) {
            $goal = $this->get($t, 'savings_goals/' . $goalId, 'goal');
            $need = $finalStatus === 'cancelled' ? 'cancellation_requested' : 'active';
            if (($goal['status'] ?? '') !== $need) {
                throw new FinanceException('state_changed', 'The goal is now "' . ($goal['status'] ?? '?') . '".');
            }
            $cur = $goal['currency'] ?? '';
            $pool = $t->get('financial_accounts/goal_' . $goalId);
            $balance = $pool ? (int)($pool['data']['balance'] ?? 0) : 0;
            $members = array_values(array_unique(array_filter((array)($goal['memberIds'] ?? []), 'is_string')));
            $owner = $goal['ownerId'] ?? ($members[0] ?? '');
            if ($owner !== '' && !in_array($owner, $members, true)) {
                $members[] = $owner;
            }
            $shares = [];
            foreach ($members as $m) {
                $shares[$m] = $this->share($t, $goalId, $m);
            }
            $pay = self::split($shares, $balance, $owner);
            $wallets = [];
            foreach ($pay as $m => $amount) {
                if ($amount > 0) {
                    $wallets[$m] = $this->ledger->walletIdFor($t, $m, $cur);
                }
            }

            $state = Ledger::newState();
            $plans = [];
            $commissions = [];
            [$pct, $rule] = self::savingsCommission($goal, new \DateTimeImmutable());   // F84
            foreach ($pay as $m => $amount) {
                if ($amount > 0) {
                    // F8: the goal's commission on each member's payout (F84: before / on or after its deadline).
                    [$net, $commissions[$m]] = self::commission($amount, $pct);
                    $plans[$m] = $this->ledger->plan($t, $state, 'savings_withdrawal', $cur, 'goal_' . $goalId, $wallets[$m], $net, $commissions[$m],
                        [$m], ['kind' => 'savings_goals', 'id' => $goalId], ($finalStatus === 'cancelled' ? 'Goal cancelled: ' : 'Goal paid out: ') . ($goal['name'] ?? ''));
                }
            }
            if ($balance > 0 && ($state['accounts']['goal_' . $goalId]['balance'] ?? null) !== 0) {
                throw new FinanceException('invalid_state', 'The pool would not end at 0.');
            }
            $last = $goal['lastTxId'] ?? '';
            foreach ($plans as $p) {
                $last = $this->ledger->write($t, $state, $p, Auth::id())['txId'];
            }
            $changes = ['status' => $finalStatus, 'savedAmount' => 0, 'lastTxId' => $last, 'updatedAt' => Value::serverTimestamp()];
            if ($finalStatus === 'cancelled') {
                $changes['cancelledAt'] = Value::serverTimestamp();
            }
            if (array_sum($commissions) > 0) {
                $changes['commissionTaken'] = array_sum($commissions);
                $changes['commissionPercentApplied'] = $pct;   // F84
                $changes['commissionRule'] = $rule;
            }
            $t->update('savings_goals/' . $goalId, $changes);
            Audit::add($t, 'savings.pay_out_' . $finalStatus, 'savings_goals', $goalId, ['status' => $goal['status'], 'balance' => $balance],
                ['status' => $finalStatus, 'paid' => $pay, 'commission' => array_sum($commissions)]);
            return $pay;
        });
    }

    /**
     * Splits $balance among the members' shares: in full when it covers them,
     * else pro rata (floored); whatever is left (rounding, or a balance above
     * the shares) goes to the owner, so the total is exactly $balance.
     */
    public static function split(array $shares, $balance, $owner)
    {
        $total = array_sum($shares);
        $pay = [];
        foreach ($shares as $m => $s) {
            $pay[$m] = $total <= $balance ? $s : ($total > 0 ? intdiv($s * $balance, $total) : 0);
        }
        $rest = $balance - array_sum($pay);
        if ($rest !== 0 && $owner !== '') {
            $pay[$owner] = ($pay[$owner] ?? 0) + $rest;
        }
        return $pay;
    }

    public function savingsKeep($goalId)
    {
        return $this->db->transaction(function (Transaction $t) use ($goalId) {
            $goal = $this->get($t, 'savings_goals/' . $goalId, 'goal');
            if (($goal['status'] ?? '') !== 'cancellation_requested') {
                throw new FinanceException('state_changed', 'No cancellation is requested.');
            }
            $t->update('savings_goals/' . $goalId, ['status' => 'active', 'updatedAt' => Value::serverTimestamp()]);
            Audit::add($t, 'savings.keep', 'savings_goals', $goalId, ['status' => 'cancellation_requested'], ['status' => 'active']);
        });
    }

    /* ============================================================= tontines */

    /**
     * Approves a payout the beneficiary cannot approve (they are the only
     * admin): pays the cycle's collected amount from the pot and moves the
     * tontine to its next cycle (or completes it). F31: in a tontine with a
     * pot, pays the pot amount; the rest stays in the fund, and the tontine
     * moves on only when every beneficiary of the cycle is paid.
     */
    public function tontinePayoutApprove($payoutId)
    {
        return $this->db->transaction(function (Transaction $t) use ($payoutId) {
            $p = $this->get($t, 'tontine_payouts/' . $payoutId, 'payout');
            if (($p['status'] ?? '') !== 'pending_approval') {
                throw new FinanceException('state_changed', 'This payout is now "' . ($p['status'] ?? '?') . '".');
            }
            $tontine = $this->get($t, 'tontines/' . $p['tontineId'], 'tontine');
            if (($tontine['status'] ?? '') !== 'active') {
                throw new FinanceException('invalid_state', 'The tontine is not active (' . ($tontine['status'] ?? '?') . ').');
            }
            $admins = array_values((array)($tontine['adminIds'] ?? []));
            if ($admins !== [$p['beneficiaryUserId']]) {
                throw new FinanceException('not_needed', 'Another tontine admin can approve this payout in the app.');
            }
            $cycleId = $p['cycleId'] ?? ($p['tontineId'] . '_' . ($p['cycleNumber'] ?? ''));
            $cycle = $this->get($t, 'tontine_cycles/' . $cycleId, 'cycle');
            $number = (int)($cycle['number'] ?? $p['cycleNumber'] ?? 0);
            $next = $t->get('tontine_cycles/' . $p['tontineId'] . '_' . ($number + 1));
            $amount = (int)($cycle['collectedAmount'] ?? 0);
            if ($amount <= 0) {
                throw new FinanceException('nothing_to_collect', 'This cycle has collected nothing.');
            }
            if (self::tontinePotInvalid($tontine)) {
                throw new FinanceException('invalid_pot', 'The pot or the duration of this tontine is not valid.');
            }
            $last = true;   // the cycle's last payout
            if (self::tontineHasPot($tontine)) {
                $waiting = self::tontinePotPayoutCheck($tontine, $cycle, $p, $cycleId, $t->query('tontine_payouts', [['tontineId', '==', $p['tontineId']]], [], 1000), $payoutId);
                $last = !$waiting;
                $amount = self::tontinePotAmount($tontine);
            }
            $cur = $tontine['currency'] ?? ($cycle['currency'] ?? '');
            /* F21: the tontine's admin commission (copied onto it at creation;
             * none on older tontines) goes to Spideli's platform account as the
             * posting's fee; the member receives the rest. */
            [$net, $commission, $pct] = self::tontineCommission($amount, $tontine);
            $wallet = $this->ledger->walletIdFor($t, $p['beneficiaryUserId'], $cur);
            $state = Ledger::newState();
            $plan = $this->ledger->plan($t, $state, 'tontine_payout', $cur, $tontine['potAccountId'] ?? ('tontine_' . $p['tontineId']), $wallet, $net, $commission,
                [$p['beneficiaryUserId']], ['kind' => 'tontine_payouts', 'id' => $payoutId], 'Tontine payout: ' . ($tontine['name'] ?? '') . ' #' . $number);
            $tx = $this->ledger->write($t, $state, $plan, Auth::id());

            $t->update('tontine_payouts/' . $payoutId, ['status' => 'paid', 'amount' => $net, 'grossAmount' => $amount, 'commission' => $commission,
                'commissionPercent' => $pct, 'txId' => $tx['txId'], 'reference' => $tx['reference'],
                'approvedBy' => $this->admin(), 'approvedAt' => Value::serverTimestamp(), 'paidAt' => Value::serverTimestamp()]);
            $t->update('tontine_cycles/' . $cycleId, ($last ? ['status' => 'paid', 'paidAt' => Value::serverTimestamp()] : []) + ['lastTxId' => $tx['txId'], 'updatedAt' => Value::serverTimestamp()]);
            if (!$last) {
                // F31: other members of this cycle are still to be paid
            } elseif ($next) {
                $t->update('tontine_cycles/' . $next['id'], ['status' => 'collecting', 'updatedAt' => Value::serverTimestamp()]);
                $t->update('tontines/' . $p['tontineId'], ['currentCycle' => $number + 1, 'nextDueAt' => $next['data']['dueDate'] ?? null, 'updatedAt' => Value::serverTimestamp()]);
            } else {
                $t->update('tontines/' . $p['tontineId'], ['status' => 'completed', 'completedAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp()]);
            }
            Audit::add($t, 'tontine.payout_approve', 'tontine_payouts', $payoutId, ['status' => 'pending_approval'],
                ['status' => 'paid', 'amount' => $net, 'commission' => $commission, 'txId' => $tx['txId'], 'cyclePaid' => $last, 'completed' => $last && !$next]);
            return array_merge($p, ['amount' => $net, 'currency' => $cur, 'tontineName' => $tontine['name'] ?? '']);   // the amount paid, not the request's
        });
    }

    /* ------------------------------------- pot and duration (F31) */

    /** F31: the creator set the pot and the duration. Every older tontine: no. */
    public static function tontineHasPot(array $tontine)
    {
        return self::tontinePotAmount($tontine) > 0 && self::tontineDuration($tontine) > 0;
    }

    /** F31: what each member receives (minor units); 0 = not set, or not a whole number. */
    public static function tontinePotAmount(array $tontine)
    {
        return self::whole($tontine['potAmount'] ?? null);
    }

    /** F31: the number of cycles the creator set; 0 = not set, or not a whole number. */
    public static function tontineDuration(array $tontine)
    {
        return self::whole($tontine['durationCycles'] ?? null);
    }

    /** F31: a pot or a duration is there but cannot be used: such a tontine is never paid as an older one. */
    public static function tontinePotInvalid(array $tontine)
    {
        $set = function ($v) { return $v !== null && $v !== '' && $v !== 0; };
        return !self::tontineHasPot($tontine) && ($set($tontine['potAmount'] ?? null) || $set($tontine['durationCycles'] ?? null));
    }

    private static function whole($v)   // an app may save 12 as 12.0 or "12"
    {
        return is_numeric($v) && (float)$v > 0 && (float)$v < 9.0e15 && (float)$v === floor((float)$v) ? (int)(float)$v : 0;
    }

    /**
     * F69 (client, 23 Dec 2026): how many times each member receives the pot. A duration longer than the members repeats
     * the rotation in rounds (3 members over 12 cycles = 4 rounds, one member paid per cycle); it must then be a multiple of
     * the members. 1 for every F31 tontine (at least as many members as cycles). 0 = the duration cannot be used.
     */
    public static function tontineRounds($members, $duration)
    {
        $members = (int)$members;
        $duration = (int)$duration;
        if ($members < 1 || $duration < 1) {
            return 0;
        }
        if ($duration <= $members) {
            return 1;
        }
        return $duration % $members === 0 ? intdiv($duration, $members) : 0;
    }

    /** F69: the contribution of each member per cycle: pot / duration (F31), or pot / members when the rotation repeats. */
    public static function tontineContributionFor($pot, $members, $duration)
    {
        $rounds = self::tontineRounds($members, $duration);
        if ($rounds === 0) {
            return 0;
        }
        $total = (int)$pot * ($rounds > 1 ? (int)$duration : (int)$members);   // everything paid out over the tontine
        $per = (int)$members * (int)$duration;                                   // contributions over the tontine
        return $total % $per === 0 ? intdiv($total, $per) : 0;
    }

    /**
     * F31: how many members receive the pot in each cycle (1 => n, ...), for
     * everybody to be paid once within the duration and the fund never to be
     * negative: floor(members x k / duration) paid after cycle k.
     * F69: in rounds (more cycles than members), one member per cycle.
     */
    public static function tontineSchedule($members, $duration)
    {
        $out = [];
        if (self::tontineRounds($members, $duration) > 1) {
            return array_fill(1, (int)$duration, 1);
        }
        for ($k = 1; $k <= $duration; $k++) {
            $out[$k] = intdiv($members * $k, $duration) - intdiv($members * ($k - 1), $duration);
        }
        return $out;
    }

    /** The members receiving in a cycle, in order (one, except in a tontine with a pot). */
    public static function tontineBeneficiaries(array $cycle)
    {
        $list = array_values(array_unique(array_filter((array)($cycle['beneficiaryUserIds'] ?? []), function ($u) { return is_string($u) && $u !== ''; })));
        return $list ?: array_values(array_filter([(string)($cycle['beneficiaryUserId'] ?? '')], 'strlen'));
    }

    /**
     * F31: refuses a payout that does not follow the plan; returns the cycle's
     * other beneficiaries still to be paid. $payouts: the tontine's payouts.
     */
    private static function tontinePotPayoutCheck(array $tontine, array $cycle, array $payout, $cycleId, array $payouts, $payoutId)
    {
        $uid = (string)($payout['beneficiaryUserId'] ?? '');
        $beneficiaries = self::tontineBeneficiaries($cycle);
        if (!in_array($uid, $beneficiaries, true)) {
            throw new FinanceException('not_beneficiary', 'This member does not receive in this cycle.');
        }
        if (($cycle['status'] ?? '') !== 'payout_pending' || (int)($cycle['collectedAmount'] ?? 0) < (int)($cycle['expectedAmount'] ?? 0)) {
            throw new FinanceException('not_collected', 'Every member must have paid this cycle first.');
        }
        $paid = [];
        // F69: in rounds, a member receives once per round (3 members over 12 cycles: 4 times), never twice in a cycle.
        $members = count(array_unique(array_filter((array)($tontine['memberIds'] ?? []), 'is_string')));
        $rounds = max(1, self::tontineRounds($members, self::tontineDuration($tontine)));
        $received = 0;
        foreach ($payouts as $x) {
            if ($x['id'] !== $payoutId && ($x['data']['status'] ?? '') === 'paid') {
                $who = (string)($x['data']['beneficiaryUserId'] ?? '');
                if ($who === $uid && (($x['data']['cycleId'] ?? '') === $cycleId || ++$received >= $rounds)) {
                    throw new FinanceException('already_paid', $rounds > 1 ? 'This member has already received the pot in this cycle or in every round.' : 'This member has already received the pot in this tontine.');
                }
                if (($x['data']['cycleId'] ?? '') === $cycleId) {
                    $paid[$who] = true;
                }
            }
        }
        return array_values(array_filter($beneficiaries, function ($b) use ($uid, $paid) { return $b !== $uid && !isset($paid[$b]); }));
    }

    /** F31: the payouts to create when a cycle has collected everything (id => document). */
    public static function tontinePayoutsDue(array $tontine, $tontineId, array $cycle, $cycleId, $collected)
    {
        $pot = self::tontineHasPot($tontine);
        $out = [];
        foreach ($pot ? self::tontineBeneficiaries($cycle) : [(string)($cycle['beneficiaryUserId'] ?? '')] as $uid) {
            $id = $pot ? $cycleId . '_' . $uid : $cycleId;
            $out[$id] = ['id' => $id, 'tontineId' => $tontineId, 'cycleId' => $cycleId, 'cycleNumber' => (int)($cycle['number'] ?? 0), 'beneficiaryUserId' => $uid,
                'amount' => $pot ? self::tontinePotAmount($tontine) : $collected, 'currency' => (string)($tontine['currency'] ?? ($cycle['currency'] ?? '')),
                'status' => 'pending_approval', 'createdAt' => Value::serverTimestamp()];
        }
        return $out;
    }

    /** F31: what does not add up in a tontine with a pot ([] = fine). $cycles: rows. */
    public static function tontinePotProblems(array $tontine, array $cycles)
    {
        if (!self::tontineHasPot($tontine)) {
            return self::tontinePotInvalid($tontine) ? ['The pot or the duration of this tontine is not valid.'] : [];
        }
        $out = [];
        $duration = self::tontineDuration($tontine);
        $pot = self::tontinePotAmount($tontine);
        $contribution = (int)($tontine['contributionAmount'] ?? 0);
        $members = array_values(array_unique(array_filter((array)($tontine['memberIds'] ?? []), 'is_string')));
        $rounds = self::tontineRounds(count($members), $duration);   // F69
        if ($members && $rounds === 0) {
            $out[] = 'With more cycles than members, the number of cycles must be a multiple of the number of members.';
        } elseif ($rounds > 1 ? $contribution * count($members) !== $pot : $contribution * $duration !== $pot) {
            $out[] = $rounds > 1 ? 'The pot is not the contribution multiplied by the number of members.' : 'The pot is not the contribution multiplied by the number of cycles.';
        }
        if (!$cycles) {
            return $out;   // not started
        }
        usort($cycles, function ($a, $b) { return (int)($a['data']['number'] ?? 0) <=> (int)($b['data']['number'] ?? 0); });
        if (count($cycles) !== $duration) {
            $out[] = 'The number of cycles is not the duration.';
        }
        $all = [];
        $fund = 0;
        $short = false;
        $expected = true;
        foreach ($cycles as $c) {
            $who = self::tontineBeneficiaries($c['data']);
            $all = array_merge($all, $who);
            $expected = $expected && (int)($c['data']['expectedAmount'] ?? 0) === $contribution * count($members);
            $fund += (int)($c['data']['expectedAmount'] ?? 0) - count($who) * $pot;
            $short = $short || $fund < 0;
        }
        if (!$expected) {
            $out[] = 'A cycle does not expect one contribution from each member.';
        }
        if ($short) {
            $out[] = 'A cycle pays more than the fund will hold.';
        }
        $a = $all;
        $b = [];
        for ($r = 0; $r < max(1, $rounds); $r++) {   // F69: once per round
            $b = array_merge($b, $members);
        }
        sort($a);
        sort($b);
        if ($a !== $b) {
            $out[] = $rounds > 1 ? 'Each member must receive the pot once in every round.' : 'Each member must receive the pot exactly once.';
        }
        return $out;
    }

    /** F31: what is wrong with a restarted tontine ([] = fine). $previous: the tontine it continues, null when missing. */
    public static function tontineRestartProblems(array $tontine, array $previous = null)
    {
        if ((string)($tontine['previousTontineId'] ?? '') === '') {
            return [];
        }
        if (!$previous) {
            return ['The tontine it restarts does not exist.'];
        }
        $out = [];
        if (($previous['status'] ?? '') !== 'completed') {
            $out[] = 'The tontine it restarts is not finished.';
        }
        if (($previous['createdBy'] ?? null) !== ($tontine['createdBy'] ?? null)) {
            $out[] = 'It was not restarted by the creator of the previous tontine.';
        }
        if (($previous['currency'] ?? null) !== ($tontine['currency'] ?? null) || ($previous['regionId'] ?? null) !== ($tontine['regionId'] ?? null)) {
            $out[] = 'Its region or currency is not the previous one.';
        }
        return $out;
    }

    /**
     * F32: the creator may modify or delete (status "cancelled") a tontine
     * only before its first cycle. What does not respect that ([] = fine).
     * $cycles, $changes (tontine_changes): rows; $potBalance: int.
     */
    public static function tontineChangeProblems(array $tontine, array $cycles, array $changes, $potBalance)
    {
        $out = [];
        $creator = (string)($tontine['createdBy'] ?? '');
        $started = $tontine['startedAt'] ?? null;
        $late = $other = false;
        foreach ($changes as $c) {
            $at = $c['data']['createdAt'] ?? null;
            $late = $late || ($started instanceof \DateTimeInterface && $at instanceof \DateTimeInterface && $at > $started);
            $other = $other || (string)($c['data']['changedBy'] ?? '') !== $creator;
        }
        if ($late) {
            $out[] = 'Its settings were changed after it started.';
        }
        if ($other) {
            $out[] = 'Its settings were changed by somebody other than its creator.';
        }
        if (($tontine['status'] ?? '') === 'cancelled') {
            if ($cycles || $started) {
                $out[] = 'It was deleted after it started.';
            }
            if ((int)$potBalance !== 0) {
                $out[] = 'It was deleted but its pot is not empty.';
            }
            if ((string)($tontine['cancelledBy'] ?? '') !== $creator) {
                $out[] = 'It was deleted by somebody other than its creator.';
            }
        }
        return $out;
    }

    /**
     * F21: [paid to the member, Spideli's commission, percent] for a cycle's
     * collected amount (minor units). The percent is the tontine's own
     * commissionPercent (0 when the tontine has none); the commission is rounded
     * to whole minor units and always leaves the member something.
     */
    public static function tontineCommission($collected, array $tontine)
    {
        $pct = (float)($tontine['commissionPercent'] ?? 0);
        if (!is_finite($pct) || $pct < 0) {
            $pct = 0.0;
        }
        $pct = min($pct, 99.0);
        $commission = (int)round($collected * $pct / 100);
        $commission = max(0, min($commission, $collected - 1));
        return [$collected - $commission, $commission, $pct];
    }

    /** F12: a tontine's type; missing = "group" (every tontine created before the types). */
    public static function tontineType(array $tontine)
    {
        $type = (string)($tontine['type'] ?? '');
        return in_array($type, ['professional', 'association', 'group'], true) ? $type : 'group';
    }

    /** F12: the account that sponsors a professional / association tontine: sponsorId, else its creator. */
    public static function tontineSponsorId(array $tontine)
    {
        return (string)($tontine['sponsorId'] ?? ($tontine['createdBy'] ?? ''));
    }

    /**
     * F12 (client, 16 Nov): only a verified company may create a professional
     * tontine. Returns null when the rule holds, else why not. $sponsor is
     * users/{sponsorId} (null when missing). A verified company is a business
     * account approved in Business Accounts whose kind is "company" (missing
     * kind = company, as every business account before associations).
     */
    public static function professionalSponsorProblem(array $tontine, array $sponsor = null)
    {
        if (self::tontineType($tontine) !== 'professional') {
            return null;
        }
        if (!$sponsor) {
            return 'The sponsor account does not exist.';
        }
        if (($sponsor['accountType'] ?? '') !== 'business') {
            return 'The sponsor is not a business account.';
        }
        $profile = (array)($sponsor['businessProfile'] ?? []);
        if (($profile['kind'] ?? 'company') !== 'company') {
            return 'The sponsor is an association, not a company.';
        }
        if (($profile['status'] ?? 'pending') !== 'approved') {
            return 'The sponsor company is not verified (Business Accounts: ' . ($profile['status'] ?? 'pending') . ').';
        }
        return null;
    }

    /** F8: [paid, Spideli's commission] for an amount at a percent (same rules as the tontine commission). */
    public static function commission($amount, $percent)
    {
        $r = self::tontineCommission((int)$amount, ['commissionPercent' => is_numeric($percent) ? $percent : 0]);
        return [$r[0], $r[1]];
    }

    public function tontineSuspend($tontineId, $suspend, $reason)
    {
        self::needReason($reason);
        return $this->db->transaction(function (Transaction $t) use ($tontineId, $suspend, $reason) {
            $tn = $this->get($t, 'tontines/' . $tontineId, 'tontine');
            $from = $suspend ? 'active' : 'suspended';
            if (($tn['status'] ?? '') !== $from) {
                throw new FinanceException('state_changed', 'The tontine is now "' . ($tn['status'] ?? '?') . '".');
            }
            $to = $suspend ? 'suspended' : 'active';
            // F23: resumedAt restarts the penalty delay (nobody is penalised for the time it was suspended).
            $t->update('tontines/' . $tontineId, ['status' => $to, 'updatedAt' => Value::serverTimestamp()] + ($suspend ? [] : ['resumedAt' => Value::serverTimestamp()]));
            Audit::add($t, $suspend ? 'tontine.suspend' : 'tontine.resume', 'tontines', $tontineId, ['status' => $from], ['status' => $to], $reason);
        });
    }

    /* ---------------------------------------- tontine penalties (F23) */

    /** The tontine's penalty in minor units (0 = none, as every tontine created before F23). */
    public static function tontinePenalty(array $tontine)
    {
        return max(0, (int)($tontine['penaltyAmount'] ?? 0));
    }

    /**
     * When a cycle's penalty applies: one day after the due date plus the
     * tontine's days of grace. A cycle that opened (tontine started, previous
     * payout made) or a tontine resumed after that due date counts from then.
     * Null when the cycle has no due date.
     */
    public static function tontinePenaltyAt(array $tontine, array $cycle, array $previousCycle = null)
    {
        $from = $cycle['dueDate'] ?? null;
        if (!$from instanceof \DateTimeInterface) {
            return null;
        }
        foreach ([$tontine['startedAt'] ?? null, $tontine['resumedAt'] ?? null, $previousCycle['paidAt'] ?? null] as $opened) {
            if ($opened instanceof \DateTimeInterface && $opened > $from) {
                $from = $opened;
            }
        }
        $days = 1 + max(0, (int)($tontine['penaltyGraceDays'] ?? 0));
        return \DateTimeImmutable::createFromFormat('U', (string)$from->getTimestamp())->modify("+$days days");
    }

    /**
     * Records a cycle's penalties, once: every member who has not paid owes
     * the tontine's penalty to the cycle's beneficiary, unless nobody paid.
     * The beneficiary never owes one (it would be paid to themselves). F31:
     * with several beneficiaries it is shared equally between them (the other
     * ones, when the late member is one), one record for each. While
     * a payment is being confirmed (pending, up to 3 days) the cycle waits.
     * Returns null when nothing was decided, else ['outcome' => 'none' |
     * 'nobody_paid' | 'charged', 'penalties' => rows].
     */
    public function tontineCyclePenalties($tontineId, $cycleId, \DateTimeInterface $now)
    {
        return $this->db->transaction(function (Transaction $t) use ($tontineId, $cycleId, $now) {
            $tontine = $this->get($t, 'tontines/' . $tontineId, 'tontine');
            $cycle = $this->get($t, 'tontine_cycles/' . $cycleId, 'cycle');
            $amount = self::tontinePenalty($tontine);
            $number = (int)($cycle['number'] ?? 0);
            $previous = $number > 1 ? $t->get('tontine_cycles/' . $tontineId . '_' . ($number - 1)) : null;
            $at = self::tontinePenaltyAt($tontine, $cycle, $previous ? $previous['data'] : null);
            if ($amount === 0 || !in_array($tontine['status'] ?? '', ['active', 'completed'], true) || isset($cycle['penaltyCheckedAt'])
                || !in_array($cycle['status'] ?? '', ['collecting', 'payout_pending', 'paid'], true) || !$at || $at > $now) {
                return null;
            }
            $paid = [];
            $waiting = false;
            foreach ($t->query('tontine_contributions', [['cycleId', '==', $cycleId]]) as $c) {
                $status = $c['data']['status'] ?? '';
                if ($status === 'paid') {
                    $paid[$c['data']['userId'] ?? ''] = true;
                } elseif ($status === 'pending') {
                    $created = $c['data']['createdAt'] ?? null;
                    $waiting = $waiting || ($created instanceof \DateTimeInterface && $now->getTimestamp() - $created->getTimestamp() < 3 * 86400);
                }
            }
            if ($waiting) {
                return null;
            }
            $members = array_values(array_unique(array_filter((array)($tontine['memberIds'] ?? []), 'is_string')));
            $beneficiaries = self::tontineHasPot($tontine) ? self::tontineBeneficiaries($cycle) : array_values(array_filter([(string)($cycle['beneficiaryUserId'] ?? '')], 'strlen'));
            $late = array_values(array_filter($members, function ($m) use ($paid, $beneficiaries) {
                return !isset($paid[$m]) && $beneficiaries !== [$m];
            }));
            $outcome = !$late || !$beneficiaries ? 'none' : (array_intersect($members, array_keys($paid)) ? 'charged' : 'nobody_paid');
            $rows = [];
            foreach ($outcome === 'charged' ? $late : [] as $uid) {
                $to = array_values(array_diff($beneficiaries, [$uid]));
                foreach ($to as $i => $beneficiary) {
                    $share = intdiv($amount, count($to)) + ($i < $amount % count($to) ? 1 : 0);
                    if ($share === 0) {
                        continue;
                    }
                    $id = $cycleId . '_' . $uid . (count($beneficiaries) > 1 ? '_' . $beneficiary : '');
                    $rows[$id] = ['id' => $id, 'tontineId' => $tontineId, 'tontineName' => (string)($tontine['name'] ?? ''), 'cycleId' => $cycleId, 'cycleNumber' => $number,
                        'userId' => $uid, 'beneficiaryUserId' => $beneficiary, 'regionId' => (string)($tontine['regionId'] ?? ''),
                        'currency' => (string)($tontine['currency'] ?? ($cycle['currency'] ?? '')), 'amount' => $share, 'status' => 'owed',
                        'dueDate' => $cycle['dueDate'], 'createdAt' => Value::serverTimestamp()];
                    $t->create('tontine_penalties/' . $id, $rows[$id]);
                }
            }
            $t->update('tontine_cycles/' . $cycleId, ['penaltyCheckedAt' => Value::serverTimestamp(), 'penaltyOutcome' => $outcome, 'penaltyCount' => count($rows)]);
            Audit::add($t, 'job.tontine_penalties', 'tontine_cycles', $cycleId, [], ['outcome' => $outcome, 'members' => array_values(array_unique(array_column($rows, 'userId'))), 'amount' => $amount]);
            return ['outcome' => $outcome, 'penalties' => array_values($rows)];
        });
    }

    /* ----------------------------- automatic contribution (F29) */

    /**
     * When a member's automatic payment of a cycle is tried: from `daysBefore`
     * days before the due date until a day after the penalty date (so the run
     * that would record a penalty still tries first). [from, until], or null.
     */
    public static function tontineAutopayWindow(array $auto, array $tontine, array $cycle, array $previousCycle = null, $maxDaysBefore = 7)
    {
        $due = $cycle['dueDate'] ?? null;
        $until = self::tontinePenaltyAt($tontine, $cycle, $previousCycle);
        if (!$due instanceof \DateTimeInterface || !$until) {
            return null;
        }
        $days = max(0, min((int)($auto['daysBefore'] ?? 0), (int)$maxDaysBefore));
        return [\DateTimeImmutable::createFromFormat('U', (string)$due->getTimestamp())->modify("-$days days"), $until->modify('+1 day')];
    }

    /**
     * Pays one member's contribution to the tontine's current cycle with the
     * account they authorized, exactly as the app does: posting
     * tontine_contribution account -> pot, tontine_contributions/{cycleId}_{uid},
     * the cycle's collectedAmount, and, when everybody has paid, the cycle in
     * payout_pending with its payout record. Never a part, never another
     * account, never more than the amount authorized.
     * Returns null when there is nothing to do now, else ['result' => 'paid' |
     * 'failed', 'reason' => code, 'auto', 'tontine', 'cycle', 'completed'].
     */
    public function tontineAutopay($autoId, \DateTimeInterface $now, $maxDaysBefore = 7)
    {
        $out = null;
        try {
            return $this->db->transaction(function (Transaction $t) use ($autoId, $now, $maxDaysBefore, &$out) {
                $out = null;
                $snap = $t->get('tontine_autopay/' . $autoId);
                $auto = $snap ? $snap['data'] : null;
                $uid = (string)($auto['userId'] ?? '');
                $tid = (string)($auto['tontineId'] ?? '');
                if (!$auto || ($auto['enabled'] ?? false) !== true || $uid === '' || $tid === '' || $autoId !== $tid . '_' . $uid) {
                    return null;
                }
                $ts = $t->get('tontines/' . $tid);
                $tontine = $ts ? $ts['data'] : [];
                if (($tontine['status'] ?? '') !== 'active' || !empty($tontine['demo']) || !in_array($uid, (array)($tontine['memberIds'] ?? []), true)) {
                    return null;
                }
                $number = (int)($tontine['currentCycle'] ?? 0);
                $cycleId = $tid . '_' . $number;
                $cs = $t->get('tontine_cycles/' . $cycleId);
                $cycle = $cs ? $cs['data'] : [];
                if (($cycle['status'] ?? '') !== 'collecting' || isset($cycle['penaltyCheckedAt'])) {
                    return null;
                }
                $previous = $number > 1 ? $t->get('tontine_cycles/' . $tid . '_' . ($number - 1)) : null;
                $window = self::tontineAutopayWindow($auto, $tontine, $cycle, $previous ? $previous['data'] : null, $maxDaysBefore);
                if (!$window || $now < $window[0] || $now >= $window[1]) {
                    return null;
                }
                $contributionId = $cycleId . '_' . $uid;
                $mine = $t->get('tontine_contributions/' . $contributionId);
                if ($mine && in_array($mine['data']['status'] ?? '', ['paid', 'pending'], true)) {
                    return null;   // paid in the app, or being confirmed
                }
                $ms = $t->get('tontine_members/' . $tid . '_' . $uid);
                if (!$ms || !in_array($ms['data']['status'] ?? '', ['active', 'restricted'], true)) {
                    return null;
                }
                $cur = (string)($tontine['currency'] ?? ($cycle['currency'] ?? ''));
                $amount = (int)($tontine['contributionAmount'] ?? 0);
                $out = ['result' => 'failed', 'reason' => '', 'auto' => $auto, 'tontine' => $tontine, 'cycle' => $cycle, 'cycleId' => $cycleId, 'amount' => $amount, 'currency' => $cur, 'completed' => false];
                if ($amount <= 0 || (int)($auto['amount'] ?? 0) !== $amount || ($auto['currency'] ?? '') !== $cur) {
                    throw new FinanceException('amount_changed', 'The contribution is no longer the amount authorized.');
                }
                // the account: the member's own active wallet, or their own pocket
                $source = (array)($auto['source'] ?? []);
                $pocket = ($source['type'] ?? '') === 'pocket';
                $accountId = $pocket ? 'pocket_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)($source['pocketId'] ?? '')) : $this->ledger->walletIdFor($t, $uid, $cur);
                $acc = $t->get('financial_accounts/' . $accountId);
                if (!$acc || ($acc['data']['kind'] ?? '') !== ($pocket ? 'pocket' : 'wallet') || ($acc['data']['userId'] ?? '') !== $uid) {
                    throw new FinanceException('account_missing', 'The account authorized does not exist.');
                }
                $state = Ledger::newState();
                $plan = $this->ledger->plan($t, $state, 'tontine_contribution', $cur, $accountId, $tontine['potAccountId'] ?? ('tontine_' . $tid), $amount, 0,
                    [$uid], ['kind' => 'tontine_contributions', 'id' => $contributionId], (string)($tontine['name'] ?? ''));
                $tx = $this->ledger->write($t, $state, $plan, Auth::id() ?: 'job');

                $doc = ['id' => $contributionId, 'tontineId' => $tid, 'cycleId' => $cycleId, 'cycleNumber' => $number, 'userId' => $uid, 'amount' => $amount, 'currency' => $cur,
                    'funding' => 'wallet', 'status' => 'paid', 'txId' => $tx['txId'], 'reference' => $tx['reference'], 'autopay' => true,
                    'createdAt' => Value::serverTimestamp(), 'paidAt' => Value::serverTimestamp()];
                if ($pocket) {
                    $doc['fundingSource'] = ['type' => 'pocket', 'pocketId' => (string)$source['pocketId'], 'accountId' => $accountId, 'pocketName' => (string)($source['pocketName'] ?? '')];
                }
                $mine ? $t->set('tontine_contributions/' . $contributionId, $doc) : $t->create('tontine_contributions/' . $contributionId, $doc);

                $collected = (int)($cycle['collectedAmount'] ?? 0) + $amount;
                $completed = (int)($cycle['expectedAmount'] ?? 0) > 0 && $collected >= (int)$cycle['expectedAmount'];
                $t->update('tontine_cycles/' . $cycleId, ['collectedAmount' => Value::increment($amount), 'lastTxId' => $tx['txId'], 'updatedAt' => Value::serverTimestamp()] + ($completed ? ['status' => 'payout_pending'] : []));
                foreach ($completed ? self::tontinePayoutsDue($tontine, $tid, ['number' => $number, 'currency' => $cur] + $cycle, $cycleId, $collected) : [] as $payoutId => $payout) {
                    $t->create('tontine_payouts/' . $payoutId, $payout);
                }
                $t->update('tontine_autopay/' . $autoId, ['lastAttemptAt' => Value::serverTimestamp(), 'lastResult' => 'paid', 'lastReason' => '', 'lastCycleId' => $cycleId, 'lastPaidAt' => Value::serverTimestamp(), 'lastTxId' => $tx['txId']]);
                Audit::add($t, 'job.tontine_autopay', 'tontine_contributions', $contributionId, [], ['amount' => $amount, 'account' => $accountId, 'txId' => $tx['txId'], 'completed' => $completed]);
                return ['result' => 'paid', 'completed' => $completed] + $out;
            });
        } catch (FinanceException $e) {
            if (!$out) {
                throw $e;
            }
            $out['reason'] = $e->reason;
            $this->db->batch([$this->db->write('update', 'tontine_autopay/' . $autoId, ['lastAttemptAt' => Value::serverTimestamp(), 'lastResult' => 'failed', 'lastReason' => $e->reason, 'lastCycleId' => $out['cycleId']])]);
            return $out;
        }
    }

    /** Cancels a penalty still owed (a mistake, or a resolved dispute). A paid one is never changed. */
    public function tontinePenaltyWaive($tontineId, $penaltyId, $reason)
    {
        self::needReason($reason);
        return $this->db->transaction(function (Transaction $t) use ($tontineId, $penaltyId, $reason) {
            $p = $this->get($t, 'tontine_penalties/' . $penaltyId, 'penalty');
            if (($p['tontineId'] ?? '') !== $tontineId) {
                throw new FinanceException('missing', 'This penalty is not of this tontine.');
            }
            if (($p['status'] ?? '') !== 'owed') {
                throw new FinanceException('state_changed', 'This penalty is now "' . ($p['status'] ?? '?') . '".');
            }
            $t->update('tontine_penalties/' . $penaltyId, ['status' => 'waived', 'waivedReason' => $reason, 'waivedBy' => $this->admin(), 'waivedAt' => Value::serverTimestamp()]);
            Audit::add($t, 'tontine.penalty_waive', 'tontine_penalties', $penaltyId, ['status' => 'owed'], ['status' => 'waived'], $reason);
            return $p;
        });
    }

    /**
     * F23: what does not add up among a tontine's administrators, as
     * [[text, member id], ...]. $members are tontine_members rows. The
     * sponsor's own administrator of a professional / association tontine
     * need not be a member.
     */
    public static function tontineAdminProblems(array $tontine, array $members)
    {
        $admins = array_values(array_unique(array_filter((array)($tontine['adminIds'] ?? []), 'is_string')));
        $role = [];
        foreach ($members as $m) {
            if (in_array($m['data']['status'] ?? '', ['active', 'restricted'], true)) {
                $role[$m['data']['userId'] ?? ''] = $m['data']['role'] ?? '';
            }
        }
        $out = [];
        if (!$admins) {
            $out[] = ['The tontine has no administrator.', ''];
        }
        $creator = (string)($tontine['createdBy'] ?? '');
        if ($admins && $creator !== '' && !in_array($creator, $admins, true)) {
            $out[] = ['The creator is no longer an administrator:', $creator];
        }
        foreach ($admins as $a) {
            if (!isset($role[$a])) {
                if (!in_array(self::tontineType($tontine), ['professional', 'association'], true) && ($tontine['status'] ?? '') !== 'forming') {
                    $out[] = ['This administrator is not an active member:', $a];
                }
            } elseif ($role[$a] !== 'admin') {
                $out[] = ['The member role of this administrator is not "admin":', $a];
            }
        }
        foreach ($role as $uid => $r) {
            if ($r === 'admin' && !in_array((string)$uid, $admins, true)) {
                $out[] = ['The member role is "admin" but they are not an administrator of the tontine:', (string)$uid];
            }
        }
        return $out;
    }

    /**
     * Dispute workflow: open → under_review → resolved / rejected. Resolving
     * may restrict the member it is against in this tontine.
     */
    public function dispute($disputeId, $action, $resolution = '', $restrictMember = false)
    {
        return $this->db->transaction(function (Transaction $t) use ($disputeId, $action, $resolution, $restrictMember) {
            $d = $this->get($t, 'tontine_disputes/' . $disputeId, 'dispute');
            $status = $d['status'] ?? '';
            if ($action === 'review') {
                if ($status !== 'open') {
                    throw new FinanceException('state_changed', 'The dispute is now "' . $status . '".');
                }
                $t->update('tontine_disputes/' . $disputeId, ['status' => 'under_review']);
                Audit::add($t, 'tontine.dispute_review', 'tontine_disputes', $disputeId, ['status' => $status], ['status' => 'under_review']);
                return $d;
            }
            if (!in_array($action, ['resolved', 'rejected'], true)) {
                throw new FinanceException('invalid', 'Unknown action.');
            }
            if (!in_array($status, ['open', 'under_review'], true)) {
                throw new FinanceException('state_changed', 'The dispute is already "' . $status . '".');
            }
            self::needReason($resolution);
            $member = null;
            if ($restrictMember && $action === 'resolved' && !empty($d['againstUserId'])) {
                $member = $t->get('tontine_members/' . $d['tontineId'] . '_' . $d['againstUserId']);
            }
            $t->update('tontine_disputes/' . $disputeId, ['status' => $action, 'resolution' => $resolution, 'resolvedBy' => $this->admin(), 'resolvedAt' => Value::serverTimestamp()]);
            if ($member) {
                $t->update('tontine_members/' . $member['id'], ['status' => 'restricted']);
            }
            Audit::add($t, 'tontine.dispute_' . $action, 'tontine_disputes', $disputeId, ['status' => $status],
                ['status' => $action, 'memberRestricted' => (bool)$member], $resolution);
            return $d;
        });
    }

    private static function needReason($reason)
    {
        if (trim((string)$reason) === '') {
            throw new FinanceException('invalid', 'A reason is required.');
        }
    }
}
