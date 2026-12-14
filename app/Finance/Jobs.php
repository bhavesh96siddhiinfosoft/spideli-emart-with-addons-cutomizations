<?php

namespace App\Finance;

use Illuminate\Support\Facades\DB;

/**
 * Phase C scheduled work (spec 7): loan instalments due / overdue with the
 * late penalty / back to active, votes nobody closed, reminders and overdue
 * notices, tontine penalties (F23) and automatic contributions (F29),
 * savings targets reached, tontine
 * invitations left unanswered;
 * since Phase D1, fund holdings revalued (units unlocked after the lock-up);
 * since D2, insurance quotes expired, premiums due / overdue, lapses,
 * renewals, auto-renewals and expiry; since D3b, fixed exchange rates
 * re-posted.
 *
 * Demo records (demo: true) are never touched. Every notice is sent once
 * (finance_job_marks). Each change is its own transaction with its audit
 * entry; one failing record never stops the others. Returns a log of lines.
 */
class Jobs
{
    private $db;
    private $notifier;
    private $regions;
    private $log = [];
    private $now;

    public function __construct(Firestore $db = null, \DateTimeImmutable $now = null)
    {
        $this->db = $db ?: app(Firestore::class);
        $this->notifier = new Notifier($this->db);
        $this->regions = new Regions($this->db);
        $this->now = $now ?: new \DateTimeImmutable();
    }

    private function line($text)
    {
        $this->log[] = $text;
    }

    /** True the first time a mark is set (a notice not sent before). */
    private function once($mark)
    {
        return DB::table('finance_job_marks')->insertOrIgnore(['mark' => substr($mark, 0, 191), 'created_at' => now()]) === 1;
    }

    private function notifyOnce($mark, $uid, $type, array $values, array $data = [])
    {
        if ($uid && $this->once($mark)) {
            $this->line("  notify $type → $uid: " . $this->notifier->send($uid, $type, $values, $data));
        }
    }

    private static function demo(array $d)
    {
        return !empty($d['demo']);
    }

    private function date($ts)
    {
        return $ts instanceof \DateTimeInterface ? $ts->setTimezone(new \DateTimeZone(config('app.timezone')))->format('Y-m-d') : '';
    }

    private function settingsFor($module, array $record, $uid)
    {
        $u = $uid ? $this->db->get('users/' . $uid) : null;
        return $this->regions->moduleSettings($module, array_merge([(string)($record['regionId'] ?? '')], (array)($u['data']['regionIds'] ?? [])))[0];
    }

    public function daily()
    {
        foreach (['loanSchedules', 'loanGuarantors', 'tontineAutopay', 'tontineReminders', 'tontinePenalties', 'tontineEnded', 'savingsReminders', 'savingsTargets', 'tontineInvitations', 'investmentHoldings',
            'insuranceQuotes', 'insuranceRenewals', 'insurancePremiums', 'fixedRates', 'tontineBlacklist', 'creditScores', 'worldBankIndicators'] as $job) {
            $this->line("[$job]");
            try {
                $this->$job();
            } catch (\Throwable $e) {
                report($e);
                $this->line('  failed: ' . $e->getMessage());
            }
        }
        return $this->log;
    }

    /**
     * F11 phase 2: the later premiums of Partner Panel policies the customers paid in the app: each partner gets its share
     * (Insurance::settlePartnerPremium). Hourly, so a partner is paid within the hour of each sale.
     */
    public function partnerPremiums()
    {
        $ins = new Insurance($this->db);
        $n = 0;
        foreach ($this->db->query('insurance_premiums', [['partnerSettled', '==', false]], [], 2000) as $pr) {
            if (($pr['data']['status'] ?? '') !== 'paid' || !empty($pr['data']['demo'])) {
                continue;
            }
            try {
                $n += $ins->settlePartnerPremium($pr['id']) ? 1 : 0;
            } catch (\Throwable $e) {
                report($e);
                $this->line('  ' . $pr['id'] . ' failed: ' . $e->getMessage());
            }
        }
        $this->line("  $n partner share(s) credited");
    }

    /** F56: the World Bank indicators, once a week when the feed is on. */
    public function worldBankIndicators()
    {
        $r = (new WorldBank($this->db))->run(false);
        $this->line($r === null ? '  not due' : '  ' . $r['lastRecords'] . ' indicator(s) updated' . ($r['lastProblems'] ? ': ' . implode(' ', $r['lastProblems']) : ''));
    }

    /** F24: blacklist entries whose debt is now repaid come off. */
    public function tontineBlacklist()
    {
        $this->line('  ' . count((new Blacklist($this->db))->sweep()) . ' lifted');
    }

    /** Every member's credit score, after the day's loan and tontine updates above. */
    public function creditScores()
    {
        $this->line('  ' . (new CreditScores($this->db))->recalculateAll() . ' score(s) written');
    }

    public function hourly()
    {
        foreach (['closeVotes', 'partnerPremiums'] as $job) {   // F11 phase 2: partner premiums every hour
            $this->line("[$job]");
            try {
                $this->$job();
            } catch (\Throwable $e) {
                report($e);
                $this->line('  failed: ' . $e->getMessage());
            }
        }
        return $this->log;
    }

    /* ================================================================ loans */

    /**
     * Instalments: upcoming → due on the due date; past due + grace and not
     * fully paid → overdue with the late penalty (once per instalment, on
     * what is unpaid); loan overdue ⇄ active.
     */
    public function loanSchedules()
    {
        $grace = (int)config('finance.loan_grace_days', 3);
        $before = (int)config('finance.reminder_days_before', 2);
        foreach ($this->db->query('loan_applications', [['status', 'in', ['active', 'overdue']]], [], 500) as $loan) {
            if (self::demo($loan['data'])) {
                continue;
            }
            $id = $loan['id'];
            $l = $loan['data'];
            $lendingSet = $this->settingsFor('lending', $l, $l['borrowerId'] ?? '');
            $pct = (float)($lendingSet['latePenaltyPercent'] ?? 0);
            $capPct = (float)(((array)($lendingSet['lateFee'] ?? []))['capPercent'] ?? 0);   // F18: late fees capped
            try {
                $result = $this->db->transaction(function (Transaction $t) use ($id, $grace, $pct, $capPct) {
                    $loan = $t->get('loan_applications/' . $id);
                    $sched = $t->get('loan_schedules/' . $id);
                    if (!$loan || !$sched || !in_array($loan['data']['status'] ?? '', ['active', 'overdue'], true)) {
                        return null;
                    }
                    $items = (array)($sched['data']['installments'] ?? []);
                    $nowDue = [];
                    $nowOverdue = [];
                    $penalties = 0;
                    $room = PHP_INT_MAX;
                    if ($capPct > 0) {
                        $room = max(0, (int)floor((int)($loan['data']['amount'] ?? 0) * $capPct / 100)
                            - array_sum(array_map(function ($it) { return (int)($it['penalty'] ?? 0); }, $items)));
                    }
                    foreach ($items as $i => $it) {
                        $due = $it['dueDate'] ?? null;
                        if (!$due instanceof \DateTimeInterface) {
                            continue;
                        }
                        $status = $it['status'] ?? 'upcoming';
                        $amountDue = (int)($it['amountDue'] ?? $it['amount'] ?? 0);
                        $paid = (int)($it['paidAmount'] ?? 0);
                        if ($status === 'paid' || $paid >= $amountDue) {
                            continue;
                        }
                        $lateAfter = (new \DateTimeImmutable('@' . $due->getTimestamp()))->modify("+$grace days");
                        if ($this->now > $lateAfter && $status !== 'overdue') {
                            $penalty = 0;
                            if ((int)($it['penalty'] ?? 0) === 0 && $pct > 0) {
                                $penalty = min((int)round(($amountDue - $paid) * $pct / 100), $room);
                                $room -= $penalty;
                            }
                            $items[$i]['status'] = 'overdue';
                            $items[$i]['penalty'] = (int)($it['penalty'] ?? 0) + $penalty;
                            $items[$i]['amountDue'] = $amountDue + $penalty;
                            $penalties += $penalty;
                            $nowOverdue[] = $items[$i];
                        } elseif ($status === 'upcoming' && $due <= $this->now) {
                            $items[$i]['status'] = 'due';
                            $nowDue[] = $items[$i];
                        }
                    }
                    $anyOverdue = (bool)array_filter($items, function ($it) { return ($it['status'] ?? '') === 'overdue'; });
                    $loanStatus = $loan['data']['status'];
                    $newStatus = $anyOverdue ? 'overdue' : ((int)($loan['data']['outstandingAmount'] ?? 0) > 0 ? 'active' : $loanStatus);
                    if (!$nowDue && !$nowOverdue && $newStatus === $loanStatus) {
                        return null;
                    }
                    if ($nowDue || $nowOverdue) {
                        // The whole array is rewritten, same length (spec 6.9).
                        $t->update('loan_schedules/' . $id, ['installments' => array_values($items), 'updatedAt' => Value::serverTimestamp()]);
                    }
                    $changes = ['updatedAt' => Value::serverTimestamp()];
                    if ($newStatus !== $loanStatus) {
                        $changes['status'] = $newStatus;
                    }
                    if ($penalties > 0) {
                        $changes['outstandingAmount'] = Value::increment($penalties);
                    }
                    $t->update('loan_applications/' . $id, $changes);
                    Audit::add($t, 'job.loan_schedule', 'loan_applications', $id, ['status' => $loanStatus],
                        ['status' => $newStatus, 'due' => count($nowDue), 'overdue' => count($nowOverdue), 'penalties' => $penalties]);
                    return ['due' => $nowDue, 'overdue' => $nowOverdue, 'status' => $newStatus, 'from' => $loanStatus];
                });
            } catch (\Throwable $e) {
                report($e);
                $this->line("  loan $id failed: " . $e->getMessage());
                continue;
            }
            $cur = $l['currency'] ?? '';
            if ($result) {
                $this->line("  loan $id: {$result['from']} → {$result['status']}, " . count($result['due']) . ' due, ' . count($result['overdue']) . ' overdue');
                foreach ($result['due'] as $it) {
                    $this->notifyOnce("loan_due_{$id}_{$it['number']}", $l['borrowerId'] ?? '', 'loan_repayment_due',
                        ['amount' => Money::format((int)$it['amountDue'], $cur), 'dueDate' => $this->date($it['dueDate'])], ['loanId' => $id]);
                }
                foreach ($result['overdue'] as $it) {
                    $this->notifyOnce("loan_overdue_{$id}_{$it['number']}", $l['borrowerId'] ?? '', 'loan_repayment_overdue',
                        ['amount' => Money::format((int)$it['amountDue'] - (int)($it['paidAmount'] ?? 0), $cur)], ['loanId' => $id]);
                }
            }
            // Reminder a few days before the next instalment.
            $sched = $this->db->get('loan_schedules/' . $id);
            foreach ((array)($sched['data']['installments'] ?? []) as $it) {
                $due = $it['dueDate'] ?? null;
                if (($it['status'] ?? '') === 'upcoming' && $due instanceof \DateTimeInterface && $due > $this->now
                    && $due <= $this->now->modify("+$before days")) {
                    $this->notifyOnce("loan_due_{$id}_{$it['number']}", $l['borrowerId'] ?? '', 'loan_repayment_due',
                        ['amount' => Money::format((int)($it['amountDue'] ?? $it['amount'] ?? 0), $cur), 'dueDate' => $this->date($due)], ['loanId' => $id]);
                }
            }
        }
    }

    /**
     * F35: the guarantor is warned, then charged, for the instalments still
     * unpaid after the region's days (after the instalments above were marked
     * late). Regions that turned it on only.
     */
    public function loanGuarantors()
    {
        $loans = new Loans($this->db);
        foreach ($this->db->query('loan_applications', [['status', '==', 'overdue']], [], 500) as $loan) {
            $l = $loan['data'];
            $gid = Loans::chargeableGuarantor($l);
            if (self::demo($l) || !$gid) {
                continue;
            }
            $set = (array)($this->settingsFor('lending', $l, $l['borrowerId'] ?? '')['guarantor'] ?? []);
            if (($set['autoCharge'] ?? false) !== true) {
                continue;
            }
            $after = is_numeric($set['chargeAfterDays'] ?? null) ? (int)$set['chargeAfterDays'] : 7;
            $warn = is_numeric($set['warnDaysBefore'] ?? null) ? (int)$set['warnDaysBefore'] : 3;
            $id = $loan['id'];
            $cur = (string)($l['currency'] ?? '');
            $names = [];
            foreach ([$gid, (string)($l['borrowerId'] ?? '')] as $u) {
                $d = $u !== '' ? $this->db->get('users/' . $u) : null;
                $names[$u] = $d ? trim(($d['data']['firstName'] ?? '') . ' ' . ($d['data']['lastName'] ?? '')) : '';
            }
            $link = ['loanId' => $id];
            // the warning, a few days before
            if ($warn > 0) {
                $sched = $this->db->get('loan_schedules/' . $id);
                $soon = Loans::guarantorDue((array)($sched['data']['installments'] ?? []), $this->now->modify("+$warn days"), $after);
                $now = Loans::guarantorDue((array)($sched['data']['installments'] ?? []), $this->now, $after);
                foreach (array_diff_key($soon, $now) as $number => $unpaid) {
                    $values = ['amount' => Money::format($unpaid, $cur), 'borrowerName' => $names[$l['borrowerId'] ?? ''] ?? '', 'guarantorName' => $names[$gid], 'days' => (string)$warn];
                    $this->notifyOnce("loan_guarantor_warning_{$id}_{$number}", $gid, 'loan_guarantor_warning', $values, $link);
                    $this->notifyOnce("loan_guarantor_will_pay_{$id}_{$number}", $l['borrowerId'] ?? '', 'loan_guarantor_will_pay', $values, $link);
                }
            }
            try {
                $r = $loans->chargeGuarantor($id, $this->now, $after);
            } catch (\Throwable $e) {
                report($e);
                $this->line("  loan $id: guarantor not charged: " . $e->getMessage());
                continue;
            }
            if (!$r) {
                continue;
            }
            $values = ['amount' => Money::format($r['amount'], $cur), 'due' => Money::format($r['due'], $cur), 'borrowerName' => $names[$l['borrowerId'] ?? ''] ?? '', 'guarantorName' => $names[$gid]];
            if ($r['result'] === 'empty') {
                $this->line("  loan $id: the guarantor's wallet holds nothing");
                $this->notifyOnce("loan_guarantor_empty_{$id}_" . $this->now->format('Ymd'), $gid, 'loan_guarantor_charge_failed', $values, $link);
                continue;
            }
            $this->line("  loan $id: guarantor charged {$r['amount']} of {$r['due']}");
            $this->notifyOnce('loan_guarantor_charged_' . $r['txId'], $gid, 'loan_guarantor_charged', $values + ['remaining' => Money::format($r['remaining'], $cur)], $link);
            $this->notifyOnce('loan_guarantor_paid_for_you_' . $r['txId'], $l['borrowerId'] ?? '', 'loan_guarantor_paid_for_you', $values + ['owed' => Money::format($r['owed'], $cur)], $link);
        }
    }

    /** Votes past votingEndsAt that nobody closed (hourly). */
    public function closeVotes()
    {
        $loans = new Loans($this->db);
        foreach ($this->db->query('loan_applications', [['status', '==', 'voting']], [], 300) as $loan) {
            $l = $loan['data'];
            $ends = $l['votingEndsAt'] ?? null;
            if (self::demo($l) || !$ends instanceof \DateTimeInterface || $ends > $this->now) {
                continue;
            }
            try {
                $r = $loans->closeVote($loan['id'], $this->settingsFor('lending', $l, $l['borrowerId'] ?? ''));
            } catch (\Throwable $e) {
                $this->line("  loan {$loan['id']} failed: " . $e->getMessage());
                continue;
            }
            $this->line("  loan {$loan['id']}: vote closed → {$r['status']}");
            Notices::loanVoteClosed($this->notifier, $l + ['id' => $loan['id']], $r['status']);
        }
    }

    /* ============================================================= tontines */

    /** F29: what a member reads when their automatic payment could not be made. */
    private static function autopayReason($code)
    {
        return ['insufficient_funds' => __('there is not enough money in the account you chose.'),
            'amount_changed' => __('the contribution is no longer the amount you authorized.')][$code] ?? __('the account you chose cannot be used.');
    }

    /**
     * F29: contributions paid for the members who authorized it (before the
     * reminders and the penalties). Regions that offer it only.
     */
    public function tontineAutopay()
    {
        $groups = new Groups($this->db);
        $regions = [];
        foreach ($this->db->query('tontine_autopay', [['enabled', '==', true]], [], 5000) as $a) {
            $d = $a['data'];
            try {
                $tn = $this->db->get('tontines/' . (preg_match('/^[A-Za-z0-9_-]{1,128}$/', (string)($d['tontineId'] ?? '')) ? $d['tontineId'] : '_'));
                if (!$tn || ($tn['data']['status'] ?? '') !== 'active') {
                    continue;
                }
                $region = (string)($tn['data']['regionId'] ?? '');   // the tontine's, never what the app wrote
                if (!isset($regions[$region])) {
                    $regions[$region] = (array)($this->regions->moduleSettings('tontines', [$region])[0]['autopay'] ?? []);
                }
                if (($regions[$region]['enabled'] ?? false) !== true) {
                    continue;
                }
                $max = $regions[$region]['maxDaysBefore'] ?? 7;
                $r = $groups->tontineAutopay($a['id'], $this->now, is_numeric($max) ? (int)$max : 7);
            } catch (\Throwable $e) {
                report($e);
                $this->line("  automatic payment {$a['id']} failed: " . $e->getMessage());
                continue;
            }
            if (!$r) {
                continue;
            }
            $this->line("  automatic payment {$a['id']}: {$r['result']} {$r['reason']}");
            $values = ['amount' => Money::format($r['amount'], $r['currency']), 'tontineName' => $r['tontine']['name'] ?? '', 'cycle' => (string)($r['cycle']['number'] ?? ''),
                'dueDate' => $this->date($r['cycle']['dueDate'] ?? null)];
            $link = ['tontineId' => $d['tontineId'] ?? '', 'cycleId' => $r['cycleId']];
            if ($r['result'] === 'failed') {
                $this->notifyOnce('tontine_autopay_failed_' . $r['cycleId'] . '_' . $d['userId'], $d['userId'], 'tontine_autopay_failed', $values + ['reason' => self::autopayReason($r['reason'])], $link);
                continue;
            }
            $source = (array)($d['source'] ?? []);
            $values['source'] = ($source['type'] ?? '') === 'pocket' ? __('your pocket') . ' "' . ($source['pocketName'] ?? '') . '"' : __('your Finance wallet');
            $this->notifyOnce('tontine_autopay_paid_' . $r['cycleId'] . '_' . $d['userId'], $d['userId'], 'tontine_autopay_paid', $values, $link);
            if ($r['completed']) {   // everybody has paid: the other administrators approve the payout, as after the last payment in the app
                foreach (Groups::tontinePayoutsDue($r['tontine'], $d['tontineId'], $r['cycle'], $r['cycleId'], (int)($r['cycle']['expectedAmount'] ?? 0)) as $payoutId => $payout) {
                    $beneficiary = $payout['beneficiaryUserId'];
                    $u = $beneficiary !== '' ? $this->db->get('users/' . $beneficiary) : null;
                    $name = $u ? trim(($u['data']['firstName'] ?? '') . ' ' . ($u['data']['lastName'] ?? '')) : '';
                    foreach ((array)($r['tontine']['adminIds'] ?? []) as $admin) {
                        if ($admin !== $beneficiary) {
                            $this->notifyOnce('tontine_payout_pending_' . $payoutId . '_' . $admin, $admin, 'tontine_payout_pending_approval',
                                ['amount' => Money::format($payout['amount'], $r['currency']), 'beneficiaryName' => $name, 'tontineName' => $r['tontine']['name'] ?? ''], $link);
                        }
                    }
                }
            }
        }
    }

    /** Due soon → tontine_contribution_due; past due → tontine_contribution_overdue (notices only). */
    public function tontineReminders()
    {
        $before = (int)config('finance.reminder_days_before', 2);
        foreach ($this->db->query('tontines', [['status', '==', 'active']], [], 300) as $tn) {
            $d = $tn['data'];
            if (self::demo($d)) {
                continue;
            }
            $cycle = $this->db->get('tontine_cycles/' . $tn['id'] . '_' . (int)($d['currentCycle'] ?? 0));
            if (!$cycle || ($cycle['data']['status'] ?? '') !== 'collecting') {
                continue;
            }
            $due = $cycle['data']['dueDate'] ?? null;
            if (!$due instanceof \DateTimeInterface) {
                continue;
            }
            $paid = [];
            foreach ($this->db->query('tontine_contributions', [['cycleId', '==', $cycle['id']]]) as $c) {
                $paid[$c['data']['userId'] ?? ''] = true;
            }
            $values = ['amount' => Money::format((int)($d['contributionAmount'] ?? 0), $d['currency'] ?? ''), 'tontineName' => $d['name'] ?? '', 'dueDate' => $this->date($due)];
            foreach ((array)($d['memberIds'] ?? []) as $uid) {
                if (isset($paid[$uid])) {
                    continue;
                }
                if ($due < $this->now) {
                    $this->notifyOnce("tontine_overdue_{$cycle['id']}_$uid", $uid, 'tontine_contribution_overdue', $values, ['tontineId' => $tn['id'], 'cycleId' => $cycle['id']]);
                } elseif ($due <= $this->now->modify("+$before days")) {
                    $this->notifyOnce("tontine_due_{$cycle['id']}_$uid", $uid, 'tontine_contribution_due', $values, ['tontineId' => $tn['id'], 'cycleId' => $cycle['id']]);
                }
            }
        }
    }

    /**
     * F23: past the due date (+ the tontine's days of grace), each member who
     * has not paid owes the tontine's penalty, once per cycle, unless nobody
     * paid. Only tontines created with a penalty. Nothing is taken here: the
     * member pays it in the app, to the cycle's beneficiary.
     */
    public function tontinePenalties()
    {
        $groups = new Groups($this->db);
        foreach ($this->db->query('tontines', [['penaltyAmount', '>', 0]], [], 5000) as $tn) {
            $d = $tn['data'];
            if (self::demo($d) || !empty($d['penaltiesClosedAt']) || !in_array($d['status'] ?? '', ['active', 'completed'], true)) {
                continue;
            }
            try {
                $open = 0;
                foreach ($this->db->query('tontine_cycles', [['tontineId', '==', $tn['id']]], [], 300) as $c) {
                    if (isset($c['data']['penaltyCheckedAt'])) {
                        continue;
                    }
                    $r = null;
                    if (in_array($c['data']['status'] ?? '', ['collecting', 'payout_pending', 'paid'], true)) {
                        $r = $groups->tontineCyclePenalties($tn['id'], $c['id'], $this->now);
                    }
                    if (!$r) {
                        $open++;
                        continue;
                    }
                    $this->line("  tontine {$tn['id']} cycle {$c['id']}: {$r['outcome']}, " . count($r['penalties']) . ' penalt(y/ies)');
                    $byMember = [];   // F31: one notice, whatever the number of beneficiaries it is shared between
                    foreach ($r['penalties'] as $p) {
                        $byMember[$p['userId']] = ['amount' => ($byMember[$p['userId']]['amount'] ?? 0) + $p['amount']] + ($byMember[$p['userId']] ?? $p);
                    }
                    foreach ($byMember as $p) {
                        $this->notifyOnce('tontine_penalty_' . $c['id'] . '_' . $p['userId'], $p['userId'], 'tontine_penalty_charged',
                            ['amount' => Money::format($p['amount'], $p['currency']), 'tontineName' => $p['tontineName'], 'cycle' => (string)$p['cycleNumber'], 'dueDate' => $this->date($p['dueDate'])],
                            ['tontineId' => $tn['id'], 'cycleId' => $c['id'], 'penaltyId' => $p['id']]);
                    }
                }
                if ($open === 0 && ($d['status'] ?? '') === 'completed') {   // nothing left to check: not read again
                    $this->db->batch([$this->db->write('update', 'tontines/' . $tn['id'], ['penaltiesClosedAt' => Value::serverTimestamp()])]);
                }
            } catch (\Throwable $e) {
                report($e);
                $this->line("  tontine {$tn['id']} failed: " . $e->getMessage());
            }
        }
    }

    /** F31: a tontine finished in the last 30 days, not restarted yet → its creator is told, once. Regions that offer it only. */
    public function tontineEnded()
    {
        $regions = [];
        foreach ($this->db->query('tontines', [['status', '==', 'completed']], [], 2000) as $tn) {
            $d = $tn['data'];
            $at = $d['completedAt'] ?? null;
            $owner = (string)($d['createdBy'] ?? '');
            if (self::demo($d) || $owner === '' || !$at instanceof \DateTimeInterface || $at < $this->now->modify('-30 days')) {
                continue;
            }
            $region = (string)($d['regionId'] ?? '');
            if (!isset($regions[$region])) {
                $regions[$region] = ($this->regions->moduleSettings('tontines', [$region])[0]['restart']['enabled'] ?? false) === true;
            }
            $next = $regions[$region] ? $this->db->query('tontines', [['previousTontineId', '==', $tn['id']]], [], 20) : [];
            if (!$regions[$region] || array_filter($next, function ($n) { return ($n['data']['status'] ?? '') !== 'cancelled'; })) {   // F32: a deleted restart does not count
                continue;
            }
            $this->notifyOnce('tontine_ended_' . $tn['id'], $owner, 'tontine_ended', ['tontineName' => $d['name'] ?? ''], ['tontineId' => $tn['id']]);
        }
    }

    /** Invitations still "invited" after the tontine started, or was deleted (F32) → removed. */
    public function tontineInvitations()
    {
        foreach ($this->db->query('tontine_members', [['status', '==', 'invited']], [], 500) as $m) {
            if (self::demo($m['data'])) {
                continue;
            }
            $tn = $this->db->get('tontines/' . ($m['data']['tontineId'] ?? ''));
            if (!$tn || !in_array($tn['data']['status'] ?? '', ['active', 'completed', 'cancelled'], true)) {
                continue;
            }
            try {
                $this->db->transaction(function (Transaction $t) use ($m) {
                    $now = $t->get('tontine_members/' . $m['id']);
                    if (!$now || ($now['data']['status'] ?? '') !== 'invited') {
                        return;
                    }
                    $t->update('tontine_members/' . $m['id'], ['status' => 'removed']);
                    Audit::add($t, 'job.tontine_invitation_removed', 'tontine_members', $m['id'], ['status' => 'invited'], ['status' => 'removed']);
                });
                $this->line("  invitation {$m['id']} removed (tontine " . ($tn['data']['status'] ?? '') . ')');
            } catch (\Throwable $e) {
                $this->line("  invitation {$m['id']} failed: " . $e->getMessage());
            }
        }
    }

    /* ============================================================== savings */

    /** Goals with a schedule: a reminder once per period to each member who has not paid in it. */
    public function savingsReminders()
    {
        $days = ['weekly' => 7, 'biweekly' => 14, 'monthly' => 30];
        foreach ($this->db->query('savings_goals', [['status', '==', 'active']], [], 500) as $g) {
            $d = $g['data'];
            $period = $days[$d['schedule']['frequency'] ?? ''] ?? 0;
            $start = $d['createdAt'] ?? null;
            if (self::demo($d) || !$period || !$start instanceof \DateTimeInterface || empty($d['schedule']['amount'])) {
                continue;
            }
            $index = (int)floor(($this->now->getTimestamp() - $start->getTimestamp()) / ($period * 86400));
            $dueDate = (new \DateTimeImmutable('@' . $start->getTimestamp()))->modify('+' . (($index + 1) * $period) . ' days');
            $periodStart = (new \DateTimeImmutable('@' . $start->getTimestamp()))->modify('+' . ($index * $period) . ' days');
            if ($dueDate > $this->now->modify('+' . (int)config('finance.reminder_days_before', 2) . ' days')) {
                continue;   // not yet close to this period's end
            }
            $paidThisPeriod = [];
            foreach ($this->db->query('savings_contributions', [['goalId', '==', $g['id']]]) as $c) {
                $at = $c['data']['createdAt'] ?? null;
                if ($at instanceof \DateTimeInterface && $at >= $periodStart && ($c['data']['status'] ?? '') === 'succeeded') {
                    $paidThisPeriod[$c['data']['userId'] ?? ''] = true;
                }
            }
            foreach ((array)($d['memberIds'] ?? []) as $uid) {
                if (!isset($paidThisPeriod[$uid])) {
                    $this->notifyOnce("savings_due_{$g['id']}_{$uid}_$index", $uid, 'savings_contribution_due',
                        ['amount' => Money::format((int)$d['schedule']['amount'], $d['currency'] ?? ''), 'goalName' => $d['name'] ?? '', 'dueDate' => $this->date($dueDate)], ['goalId' => $g['id']]);
                }
            }
        }
    }

    /** Target reached: a notice once to every member (the goal stays active, spec 6.7). */
    public function savingsTargets()
    {
        foreach ($this->db->query('savings_goals', [['status', '==', 'active']], [], 500) as $g) {
            $d = $g['data'];
            if (self::demo($d) || (int)($d['targetAmount'] ?? 0) <= 0 || (int)($d['savedAmount'] ?? 0) < (int)$d['targetAmount']) {
                continue;
            }
            foreach ((array)($d['memberIds'] ?? []) as $uid) {
                $this->notifyOnce("savings_target_{$g['id']}_$uid", $uid, 'savings_goal_completed', ['goalName' => $d['name'] ?? ''], ['goalId' => $g['id']]);
            }
        }
    }

    /* ========================================================== investments */

    /**
     * Revalues the holdings of every fund at its current price, so units whose
     * lock-up has passed become redeemable (spec 6.10). Demo funds are skipped.
     */
    public function investmentHoldings()
    {
        $inv = new Investments($this->db);
        foreach ($this->db->query('investment_funds', [], [], 500) as $f) {
            if (self::demo($f['data'])) {
                continue;
            }
            $n = $inv->revalue($f['id'], $this->now);
            if ($n) {
                $this->line("  {$f['id']}: $n holdings revalued");
            }
        }
    }

    /* ============================================================ insurance */

    /** Priced quotes nobody accepted before validUntil → expired. */
    public function insuranceQuotes()
    {
        foreach ($this->db->query('insurance_quotes', [['status', '==', 'quoted']], [], 1000) as $q) {
            $until = Insurance::date($q['data']['validUntil'] ?? null);
            if (self::demo($q['data']) || !$until || $until > $this->now) {
                continue;
            }
            try {
                $this->db->transaction(function (Transaction $t) use ($q) {
                    $snap = $t->get('insurance_quotes/' . $q['id']);
                    if (!$snap || ($snap['data']['status'] ?? '') !== 'quoted') {
                        return;
                    }
                    $t->update('insurance_quotes/' . $q['id'], ['status' => 'expired', 'updatedAt' => Value::serverTimestamp()]);
                    Audit::add($t, 'job.insurance_quote_expire', 'insurance_quotes', $q['id'], ['status' => 'quoted'], ['status' => 'expired']);
                });
                $this->line("  quote {$q['id']}: expired");
            } catch (\Throwable $e) {
                report($e);
                $this->line("  quote {$q['id']} failed: " . $e->getMessage());
            }
        }
    }

    /**
     * Renewals: an active policy within the renewal window → renewal_due at
     * its premium; a renewal the customer paid → renewed; autoRenew → paid
     * from the wallet (from 3 days before the renewal date, so a customer
     * short of money has time to top up); still not renewed after coverEnd
     * → expired.
     */
    public function insuranceRenewals()
    {
        $ins = new Insurance($this->db);
        $window = (int)config('finance.insurance_renewal_days_before', 30);
        foreach ($this->db->query('insurance_policies', [['status', 'in', ['active', 'renewal_due']]], [], 2000) as $pol) {
            $p = $pol['data'];
            $id = $pol['id'];
            if (self::demo($p)) {
                continue;
            }
            $end = Insurance::date($p['coverEnd'] ?? null);
            if (!$end) {
                continue;
            }
            $uid = $p['userId'] ?? '';
            $cur = $p['currency'] ?? '';
            try {
                if ($p['status'] === 'active') {
                    if ($end->modify("-$window days") <= $this->now) {
                        $r = $ins->startRenewal($id);
                        $this->line("  policy $id: renewal due");
                        $this->notifyOnce("ins_renewal_{$id}_" . $end->format('Ymd'), $uid, 'insurance_renewal_due', ['productName' => $p['productName'] ?? '',
                            'amount' => Money::format($r['renewalPremium'], $cur), 'renewalDate' => $this->date($end)], ['policyId' => $id]);
                    }
                    continue;
                }
                if (!empty($p['renewalRequestedAt']) && !empty($p['renewalTxId'])) {
                    $r = $ins->renewPaid($id);
                    $this->line("  policy $id: renewed (paid in the app)");
                    $this->notifyOnce("ins_renewed_{$id}_" . $end->format('Ymd'), $uid, 'insurance_policy_renewed', ['productName' => $p['productName'] ?? '', 'coverEnd' => $this->date($r['coverEnd'])], ['policyId' => $id]);
                    continue;
                }
                $renewalDate = Insurance::date($p['renewalDate'] ?? null) ?: $end;
                if (!empty($p['autoRenew']) && $renewalDate->modify('-3 days') <= $this->now) {
                    $r = $ins->autoRenew($id);
                    if ($r) {
                        $this->line("  policy $id: renewed from the wallet");
                        $this->notifyOnce("ins_renewed_{$id}_" . $end->format('Ymd'), $uid, 'insurance_policy_renewed', ['productName' => $p['productName'] ?? '', 'coverEnd' => $this->date($r['coverEnd'])], ['policyId' => $id]);
                        continue;
                    }
                    $this->line("  policy $id: auto-renewal, the wallet holds too little");
                    $this->notifyOnce("ins_autorenew_short_{$id}_" . $end->format('Ymd'), $uid, 'insurance_renewal_due', ['productName' => $p['productName'] ?? '',
                        'amount' => Money::format((int)($p['renewalPremium'] ?? 0), $cur), 'renewalDate' => $this->date($renewalDate)], ['policyId' => $id]);
                }
                if ($end < $this->now) {
                    $this->db->transaction(function (Transaction $t) use ($id) {
                        $snap = $t->get('insurance_policies/' . $id);
                        if (!$snap || ($snap['data']['status'] ?? '') !== 'renewal_due' || !empty($snap['data']['renewalRequestedAt'])) {
                            return;
                        }
                        $t->update('insurance_policies/' . $id, ['status' => 'expired', 'expiredAt' => Value::serverTimestamp(), 'nextPremiumDue' => null, 'updatedAt' => Value::serverTimestamp()]);
                        Audit::add($t, 'job.insurance_expire', 'insurance_policies', $id, ['status' => 'renewal_due'], ['status' => 'expired']);
                    });
                    $this->line("  policy $id: expired");
                }
            } catch (\Throwable $e) {
                report($e);
                $this->line("  policy $id failed: " . $e->getMessage());
            }
        }
    }

    /**
     * Premiums of active policies: upcoming → due a few days before the date,
     * → overdue after it; still unpaid long after, the policy lapses. Each
     * policy's nextPremiumDue is kept = its earliest unpaid premium's date.
     */
    public function insurancePremiums()
    {
        $before = (int)config('finance.insurance_premium_due_days_before', 7);
        $lapse = (int)config('finance.insurance_lapse_days', 30);
        $byPolicy = [];
        foreach ($this->db->query('insurance_premiums', [['status', 'in', ['upcoming', 'due', 'overdue']]], [], 5000) as $pr) {
            if (!self::demo($pr['data'])) {
                $byPolicy[$pr['data']['policyId'] ?? ''][] = $pr;
            }
        }
        $active = [];
        foreach ($this->db->query('insurance_policies', [['status', 'in', ['active', 'renewal_due']]], [], 2000) as $pol) {
            if (!self::demo($pol['data'])) {
                $active[$pol['id']] = $pol['data'];
            }
        }
        foreach ($active as $id => $p) {
            $uid = $p['userId'] ?? '';
            $cur = $p['currency'] ?? '';
            $name = $p['productName'] ?? '';
            try {
                $result = $this->db->transaction(function (Transaction $t) use ($id, $byPolicy, $before, $lapse) {
                    $pol = $t->get('insurance_policies/' . $id);
                    if (!$pol || !in_array($pol['data']['status'] ?? '', ['active', 'renewal_due'], true)) {
                        return null;
                    }
                    $rows = [];
                    foreach ($byPolicy[$id] ?? [] as $pr) {
                        $snap = $t->get('insurance_premiums/' . $pr['id']);
                        if ($snap && in_array($snap['data']['status'] ?? '', ['upcoming', 'due', 'overdue'], true)) {
                            $rows[] = $snap;
                        }
                    }
                    $changed = ['due' => [], 'overdue' => []];
                    $lapsed = false;
                    $next = null;
                    foreach ($rows as $r) {
                        $d = $r['data'];
                        $due = Insurance::date($d['dueDate'] ?? null);
                        if (!$due) {
                            continue;
                        }
                        $status = $d['status'];
                        $to = $status;
                        if ($due < $this->now) {
                            $to = 'overdue';
                        } elseif ($status === 'upcoming' && $due->modify("-$before days") <= $this->now) {
                            $to = 'due';
                        }
                        if ($to !== $status) {
                            $t->update('insurance_premiums/' . $r['id'], ['status' => $to, 'updatedAt' => Value::serverTimestamp()]);
                            $changed[$to][] = $d + ['id' => $r['id']];
                        }
                        if ($to === 'overdue' && $due->modify("+$lapse days") < $this->now) {
                            $lapsed = true;
                        }
                        $next = $next === null || $due < $next ? $due : $next;
                    }
                    $polChanges = [];
                    $current = Insurance::date($pol['data']['nextPremiumDue'] ?? null);
                    if (($current ? $current->getTimestamp() : null) !== ($next ? $next->getTimestamp() : null)) {
                        $polChanges['nextPremiumDue'] = $next;
                    }
                    if ($lapsed) {
                        $polChanges += ['status' => 'lapsed', 'statusBefore' => $pol['data']['status'], 'lapsedAt' => Value::serverTimestamp()];
                    }
                    if (!$polChanges && !$changed['due'] && !$changed['overdue']) {
                        return null;
                    }
                    if ($polChanges) {
                        $t->update('insurance_policies/' . $id, $polChanges + ['updatedAt' => Value::serverTimestamp()]);
                    }
                    Audit::add($t, 'job.insurance_premiums', 'insurance_policies', $id, ['status' => $pol['data']['status']],
                        ['status' => $lapsed ? 'lapsed' : $pol['data']['status'], 'due' => count($changed['due']), 'overdue' => count($changed['overdue']), 'nextPremiumDue' => $next]);
                    return $changed + ['lapsed' => $lapsed];
                });
            } catch (\Throwable $e) {
                report($e);
                $this->line("  policy $id premiums failed: " . $e->getMessage());
                continue;
            }
            if (!$result) {
                continue;
            }
            $this->line("  policy $id: " . count($result['due']) . ' due, ' . count($result['overdue']) . ' overdue' . ($result['lapsed'] ? ', lapsed' : ''));
            foreach ($result['due'] as $d) {
                $this->notifyOnce("ins_due_{$d['id']}", $uid, 'insurance_premium_due', ['productName' => $name, 'amount' => Money::format((int)($d['amount'] ?? 0), $cur),
                    'dueDate' => $this->date($d['dueDate'] ?? null)], ['policyId' => $id, 'premiumId' => $d['id']]);
            }
            foreach ($result['overdue'] as $d) {
                $this->notifyOnce("ins_overdue_{$d['id']}", $uid, 'insurance_premium_overdue', ['productName' => $name, 'amount' => Money::format((int)($d['amount'] ?? 0), $cur)],
                    ['policyId' => $id, 'premiumId' => $d['id']]);
            }
            if ($result['lapsed']) {
                $this->notifyOnce("ins_lapsed_$id", $uid, 'insurance_policy_lapsed', ['productName' => $name], ['policyId' => $id]);
            }
        }
    }

    /* ============================================================ content */

    /** Re-posts every exchange rate marked fixed (an official peg), so conversions keep a fresh rate. */
    public function fixedRates()
    {
        foreach ((new Content($this->db))->repostFixed() as $pair) {
            $this->line("  $pair re-posted");
        }
    }
}
