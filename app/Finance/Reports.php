<?php

namespace App\Finance;

/**
 * Phase D4 reporting (spec 6.16): live figures read from Firestore when the
 * page opens - aggregation count / sum for totals, and the documents of the
 * chosen period for flows. Each report is a table (title, columns, rows)
 * the page shows and exports to CSV.
 *
 * Only equality filters are aggregated (no composite index needed); period
 * reports read the period's documents by one date field and filter the rest
 * in PHP. An admin tied to regions sees their regions' customers and
 * currencies only.
 */
class Reports
{
    public const SECTIONS = ['users', 'money', 'aum', 'contributions', 'activity', 'loans', 'insurance', 'payouts', 'wallets', 'partners', 'commissions', 'flows'];
    /** F59: postings whose platform credit is Spideli's income, whatever their number of lines. */
    public const COMMISSION_TYPES = ['investment_commission' => 'Investments: commission on subscriptions and redemptions', 'loan_origination_fee' => 'Loans: origination fee',
        'loan_interest_commission' => 'Loans: commission on interest', 'loan_insurance_brokerage' => 'Loans: insurance brokerage', 'loan_late_fee_share' => 'Loans: share of late fees',
        'statement_fee' => 'Statement fees', 'card_fee' => 'Card fees', 'fee' => 'Other fees'];
    /** F59: postings that carry a fee or commission as an extra line to the platform account. */
    public const FEE_LINE_TYPES = ['tontine_payout' => 'Tontine payouts', 'savings_withdrawal' => 'Savings payouts', 'transfer' => 'Transfers', 'transfer_out' => 'External transfers',
        'bill_payment' => 'Bill payments', 'card_funding' => 'Card funding', 'card_withdrawal' => 'Card withdrawals', 'conversion' => 'Currency conversions', 'withdrawal' => 'Withdrawals'];
    private const MAX_ROWS = 20000;

    private $db;
    private $regions;
    private $from;
    private $to;
    public $truncated = [];

    public function __construct(Firestore $db, \DateTimeInterface $from, \DateTimeInterface $to)
    {
        $this->db = $db;
        $this->regions = new Regions($db);
        $this->from = \DateTimeImmutable::createFromInterface($from);
        $this->to = \DateTimeImmutable::createFromInterface($to);
    }

    /** The currencies of the finance regions this admin may see. */
    public function currencies()
    {
        return $this->regions->financeCurrencies();
    }

    /** The documents of a period by one date field (paged, at most MAX_ROWS). */
    private function period($collection, $field)
    {
        $rows = [];
        $seen = [];
        $after = null;
        while (count($rows) < self::MAX_ROWS) {
            $page = $this->db->query($collection, [[$field, '>=', $this->from], [$field, '<', $this->to]], [[$field, 'asc']], 1000, null, $after);
            $new = 0;
            foreach ($page as $r) {
                if (!isset($seen[$r['id']])) {
                    $seen[$r['id']] = true;
                    $rows[] = $r;
                    $new++;
                }
            }
            if ($new === 0 || count($page) < 1000) {
                break;
            }
            $after = [end($page)['data'][$field]];
        }
        if (count($rows) >= self::MAX_ROWS) {
            $this->truncated[] = $collection;
        }
        return $rows;
    }

    /**
     * Σ a number field over the documents matching equality filters, read and
     * added here: a sum aggregation with a filter needs a composite index
     * (filter field + summed field) the project does not have.
     */
    private function total($collection, $field, array $where)
    {
        $rows = $this->db->query($collection, $where, [], self::MAX_ROWS);
        if (count($rows) >= self::MAX_ROWS) {
            $this->truncated[] = $collection;
        }
        $sum = 0;
        foreach ($rows as $r) {
            $sum += (int)($r['data'][$field] ?? 0);
        }
        return $sum;
    }

    private function cur($code)
    {
        return in_array($code, $this->currencies(), true);
    }

    private static function fmt($minor, $cur)
    {
        return Money::format((int)$minor, $cur);
    }

    public function build($section)
    {
        if (!in_array($section, self::SECTIONS, true)) {
            throw new FinanceException('invalid', 'Unknown report.');
        }
        return $this->$section();
    }

    /* ============================================================ reports */

    public function users()
    {
        // Only filters Firestore serves without a composite index: equalities
        // and array-contains (merged); the restricted ones are read and
        // counted here. An admin tied to regions gets the sum of theirs.
        $allowed = Regions::allowedIds();
        $count = function (array $extra) use ($allowed) {
            if (!$allowed) {
                return $this->db->count('users', array_merge([['role', '==', 'customer']], $extra));
            }
            $n = 0;
            foreach ($allowed as $rid) {
                $c = $this->db->count('users', array_merge([['role', '==', 'customer'], ['regionIds', 'array-contains', $rid]], $extra));
                if ($c === null) {
                    return null;
                }
                $n += $c;
            }
            return $n;
        };
        $mine = function (array $u) use ($allowed) {
            return ($u['role'] ?? '') === 'customer' && (!$allowed || array_intersect((array)($u['regionIds'] ?? []), $allowed));
        };
        $new = count(array_filter($this->period('users', 'createdAt'), function ($u) use ($mine) { return $mine($u['data']); }));
        $restricted = count(array_filter($this->db->query('users', [['financeRestriction', '!=', null]], [], 5000), function ($u) use ($mine) { return $mine($u['data']); }));
        $rows = [
            [__('Customers'), $count([])],
            [__('Identity verified (KYC approved)'), $count([['kycStatus', '==', 'approved']])],   // null (refused) shows "—"
            [__('Restricted in Finance'), $restricted],
            [__('New in the period'), $new],
        ];
        foreach ($this->regions->visible(true) as $r) {
            $rows[] = [__('Customers in') . ' ' . ($r['name'] ?? $r['id']), $this->db->count('users', [['role', '==', 'customer'], ['regionIds', 'array-contains', $r['id']]])];
        }
        return ['title' => __('Users'), 'columns' => [__('Figure'), __('Number')], 'rows' => $rows,
            'note' => __('Totals now; "new" counts the customers created in the period. A customer in two regions counts in each.')];
    }

    public function money()
    {
        $rows = [];
        foreach ($this->currencies() as $cur) {
            $line = [$cur];
            foreach (['wallet', 'savings_goal', 'tontine_pot', 'loan'] as $kind) {
                $line[] = self::fmt($this->total('financial_accounts', 'balance', [['kind', '==', $kind], ['currency', '==', $cur]]), $cur);
            }
            $platform = $this->db->get('financial_accounts/' . Ledger::platformId($cur));
            $line[] = $platform ? self::fmt((int)($platform['data']['balance'] ?? 0), $cur) : '—';
            $rows[] = $line;
        }
        return ['title' => __('Money held'), 'columns' => [__('Currency'), __('Customer wallets'), __('Savings goals'), __('Tontine pots'), __('Member loans'), __('Platform account')],
            'rows' => $rows, 'note' => __('Balances now. The platform account is Spideli\'s position: negative when it has paid out more than it received.')];
    }

    public function aum()
    {
        $rows = [];
        foreach ($this->db->query('investment_funds', [], [], 500) as $f) {
            $cur = $f['data']['currency'] ?? '';
            if (!$this->cur($cur)) {
                continue;
            }
            $rows[] = [($f['data']['name'] ?? $f['id']) . (!empty($f['data']['demo']) ? ' (demo)' : ''), $cur,
                $this->db->count('investment_holdings', [['fundId', '==', $f['id']]]),
                self::fmt($this->total('investment_holdings', 'investedAmount', [['fundId', '==', $f['id']]]), $cur),
                self::fmt($this->total('investment_holdings', 'currentValue', [['fundId', '==', $f['id']]]), $cur)];
        }
        return ['title' => __('Assets under management'), 'columns' => [__('Fund'), __('Currency'), __('Holders'), __('Invested'), __('Value now')], 'rows' => $rows,
            'note' => __('The holdings at their last valuation.')];
    }

    public function contributions()
    {
        $sum = [];
        foreach ([['savings_contributions', 'succeeded', __('Collective savings')], ['tontine_contributions', 'paid', __('Tontines')]] as [$col, $status, $label]) {
            foreach ($this->period($col, 'createdAt') as $c) {
                $cur = $c['data']['currency'] ?? '';
                if (($c['data']['status'] ?? '') === $status && $this->cur($cur) && empty($c['data']['demo'])) {
                    $sum[$label][$cur]['n'] = ($sum[$label][$cur]['n'] ?? 0) + 1;
                    $sum[$label][$cur]['amount'] = ($sum[$label][$cur]['amount'] ?? 0) + (int)($c['data']['amount'] ?? 0);
                }
            }
        }
        $rows = [];
        foreach ($sum as $label => $byCur) {
            foreach ($byCur as $cur => $v) {
                $rows[] = [$label, $cur, $v['n'], self::fmt($v['amount'], $cur)];
            }
        }
        return ['title' => __('Contributions'), 'columns' => [__('Kind'), __('Currency'), __('Number'), __('Amount')], 'rows' => $rows,
            'note' => __('Savings contributions that succeeded and tontine contributions paid in the period.')];
    }

    public function activity()
    {
        $by = [];
        foreach ($this->period('ledger_transactions', 'createdAt') as $tx) {
            $d = $tx['data'];
            $cur = $d['currency'] ?? '';
            if (!$this->cur($cur)) {
                continue;
            }
            $k = ($d['type'] ?? '?') . '|' . $cur;
            $by[$k]['n'] = ($by[$k]['n'] ?? 0) + 1;
            $by[$k]['amount'] = ($by[$k]['amount'] ?? 0) + (int)($d['lines'][0]['amount'] ?? 0);
            $by[$k]['reversed'] = ($by[$k]['reversed'] ?? 0) + (($d['status'] ?? '') === 'reversed' ? 1 : 0);
        }
        ksort($by);
        $rows = [];
        foreach ($by as $k => $v) {
            [$type, $cur] = explode('|', $k);
            $rows[] = [$type, $cur, $v['n'], self::fmt($v['amount'], $cur), $v['reversed']];
        }
        return ['title' => __('Activity by posting type'), 'columns' => [__('Type'), __('Currency'), __('Postings'), __('Amount'), __('Reversed since')], 'rows' => $rows,
            'note' => __('Every ledger posting of the period, by type.')];
    }

    public function loans()
    {
        $rows = [];
        foreach (['submitted', 'under_review', 'voting', 'funding', 'agreement_pending', 'active', 'overdue', 'repaid', 'defaulted', 'rejected', 'cancelled'] as $status) {
            $line = [$status, $this->db->count('loan_applications', [['status', '==', $status]])];
            foreach ($this->currencies() as $cur) {
                $line[] = self::fmt($this->total('loan_applications', 'amount', [['status', '==', $status], ['currency', '==', $cur]]), $cur);
            }
            $rows[] = $line;
        }
        return ['title' => __('Member loans'), 'columns' => array_merge([__('Status'), __('Number')], array_map(function ($c) { return __('Amount') . ' ' . $c; }, $this->currencies())),
            'rows' => $rows, 'note' => __('Every loan by its status now.')];
    }

    public function insurance()
    {
        $rows = [];
        foreach (['pending_activation', 'active', 'renewal_due', 'lapsed', 'cancellation_requested', 'cancelled', 'expired', 'rejected'] as $s) {
            $rows[] = [__('Policies') . ': ' . $s, $this->db->count('insurance_policies', [['status', '==', $s]]), ''];
        }
        $premiums = [];
        foreach ($this->period('insurance_premiums', 'paidAt') as $p) {
            if (($p['data']['status'] ?? '') === 'paid' && empty($p['data']['refundedAt']) && $this->cur($p['data']['currency'] ?? '')) {
                $premiums[$p['data']['currency']] = ($premiums[$p['data']['currency']] ?? 0) + (int)($p['data']['amount'] ?? 0);
            }
        }
        $claims = [];
        foreach ($this->period('insurance_claims', 'paidAt') as $c) {
            if (($c['data']['status'] ?? '') === 'paid' && $this->cur($c['data']['currency'] ?? '')) {
                $claims[$c['data']['currency']] = ($claims[$c['data']['currency']] ?? 0) + (int)($c['data']['paidAmount'] ?? 0);
            }
        }
        foreach ($this->currencies() as $cur) {
            $in = $premiums[$cur] ?? 0;
            $out = $claims[$cur] ?? 0;
            $rows[] = [__('Premiums collected') . " ($cur)", self::fmt($in, $cur), ''];
            $rows[] = [__('Claims paid') . " ($cur)", self::fmt($out, $cur), $in > 0 ? __('Loss ratio') . ' ' . round($out * 100 / $in, 1) . '%' : ''];
        }
        return ['title' => __('Insurance'), 'columns' => [__('Figure'), __('Value'), __('Note')], 'rows' => $rows,
            'note' => __('Policies by status now; premiums and claims paid in the period (refunded premiums excluded).')];
    }

    public function payouts()
    {
        $rows = [];
        $now = new \DateTimeImmutable();
        foreach ([
            [__('Withdrawals'), 'wallet_operations', ['pending'], function ($d) { return ($d['type'] ?? '') === 'withdrawal'; }],
            [__('External transfers'), 'money_transfers', ['processing'], function ($d) { return ($d['channel'] ?? 'internal') !== 'internal'; }],
            [__('Bill payments'), 'utility_payment_requests', ['processing'], function ($d) { return true; }],
        ] as [$label, $col, $waitingStatus, $keep]) {
            $waiting = array_values(array_filter($this->db->query($col, [['status', 'in', $waitingStatus]], [], 2000), function ($r) use ($keep) { return $keep($r['data']) && empty($r['data']['demo']); }));
            $oldest = null;
            foreach ($waiting as $w) {
                $c = $w['data']['createdAt'] ?? null;
                if ($c instanceof \DateTimeInterface && (!$oldest || $c < $oldest)) {
                    $oldest = $c;
                }
            }
            $hours = [];
            foreach ($this->period($col, 'completedAt') as $r) {
                $c = $r['data']['createdAt'] ?? null;
                $done = $r['data']['completedAt'] ?? null;
                if ($keep($r['data']) && ($r['data']['status'] ?? '') === 'completed' && $c instanceof \DateTimeInterface && $done instanceof \DateTimeInterface) {
                    $hours[] = ($done->getTimestamp() - $c->getTimestamp()) / 3600;
                }
            }
            sort($hours);
            $rows[] = [$label, count($waiting), $oldest ? round(($now->getTimestamp() - $oldest->getTimestamp()) / 3600, 1) . ' h' : '—', count($hours),
                $hours ? round(array_sum($hours) / count($hours), 1) . ' h' : '—', $hours ? round($hours[(int)floor((count($hours) - 1) / 2)], 1) . ' h' : '—', $hours ? round(end($hours), 1) . ' h' : '—'];
        }
        return ['title' => __('Payout queues and processing times'), 'columns' => [__('Queue'), __('Waiting now'), __('Oldest waiting'), __('Completed in the period'), __('Average time'), __('Median time'), __('Longest time')],
            'rows' => $rows, 'note' => __('Time from the request to its completion.')];
    }

    /** One report as CSV text (UTF-8 with a byte-order mark, for Excel). */
    public static function csv(array $report)
    {
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, $report['columns']);
        foreach ($report['rows'] as $r) {
            fputcsv($f, array_map(function ($v) { return $v === null ? '' : (string)$v; }, $r));
        }
        rewind($f);
        return stream_get_contents($f);
    }
    /* ================================================ F59: wallets and commissions */

    /** The balances of the accounts of one kind and currency: [sum, number with money]. */
    private function balances($kind, $cur)
    {
        $rows = $this->db->query('financial_accounts', [['kind', '==', $kind], ['currency', '==', $cur]], [], self::MAX_ROWS);
        if (count($rows) >= self::MAX_ROWS) {
            $this->truncated[] = 'financial_accounts';
        }
        $sum = 0;
        $with = 0;
        foreach ($rows as $r) {
            $b = (int)($r['data']['balance'] ?? 0);
            $sum += $b;
            $with += $b > 0 ? 1 : 0;
        }
        return [$sum, $with];
    }

    /** F59: Spideli's own account and the money held for others, and the customers' wallets, per currency (now). */
    public function wallets()
    {
        $rows = [];
        foreach ($this->currencies() as $cur) {
            $acc = $this->db->getMany(['financial_accounts/' . Ledger::platformId($cur), 'financial_accounts/' . Ledger::insurancePayableId($cur), 'financial_accounts/loan_insurance_' . $cur]);
            $bal = function ($id) use ($acc) { $d = $acc['financial_accounts/' . $id] ?? null; return $d ? (int)($d['data']['balance'] ?? 0) : null; };
            [$wallets, $with] = $this->balances('wallet', $cur);
            $rows[] = [$cur, ($p = $bal(Ledger::platformId($cur))) === null ? null : self::fmt($p, $cur),
                ($i = $bal(Ledger::insurancePayableId($cur))) === null ? null : self::fmt($i, $cur), ($l = $bal('loan_insurance_' . $cur)) === null ? null : self::fmt($l, $cur),
                self::fmt($wallets, $cur), $with, $with ? self::fmt((int)round($wallets / $with), $cur) : null,
                self::fmt($this->balances('savings_goal', $cur)[0], $cur), self::fmt($this->balances('tontine_pot', $cur)[0], $cur), self::fmt($this->balances('loan', $cur)[0], $cur)];
        }
        return ['title' => __('Admin wallet and user wallets'), 'columns' => [__('Currency'), __('Admin (platform) account'), __('Held for insurers'), __('Loan insurance'),
            __('Customer wallets'), __('Wallets with money'), __('Average'), __('Savings goals'), __('Tontine pots'), __('Member loans')], 'rows' => $rows,
            'note' => __('Balances now. The admin account is Spideli\'s position: what it received (commissions, payments) minus what it paid out; negative when it has paid out more.')];
    }

    /** F59: each partner's wallet per currency (now), its pending withdrawals, and a total per kind of partner. */
    public function partners()
    {
        $names = [];
        foreach ($this->db->query('insurance_partners', [], [], 1000) as $p) {
            $names[$p['id']] = [(string)($p['data']['name'] ?? $p['id']), Partners::type($p['data'])];
        }
        $pending = [];
        foreach ($this->db->query('partner_withdrawals', [['status', '==', 'pending']], [], 2000) as $w) {
            $k = ($w['data']['partnerId'] ?? '') . '|' . ($w['data']['currency'] ?? '');
            $pending[$k] = ($pending[$k] ?? 0) + (int)($w['data']['amountMinor'] ?? 0);
        }
        $rows = $totals = [];
        $kinds = ['insurance' => __('Insurance company'), 'finance' => __('Finance company'), 'project' => __('Project management company')];
        foreach ($this->db->query('financial_accounts', [['kind', '==', 'partner']], [], 2000) as $a) {
            $cur = (string)($a['data']['currency'] ?? '');
            $pid = (string)($a['data']['partnerId'] ?? '');
            if (!$this->cur($cur)) {
                continue;
            }
            [$name, $type] = $names[$pid] ?? [$pid, 'insurance'];
            $b = (int)($a['data']['balance'] ?? 0);
            $w = $pending[$pid . '|' . $cur] ?? 0;
            $rows[] = [$name, $kinds[$type], $cur, self::fmt($b, $cur), $w ? self::fmt($w, $cur) : null, $pid];
            $totals[$type . '|' . $cur] = ($totals[$type . '|' . $cur] ?? 0) + $b;
        }
        usort($rows, function ($x, $y) { return [$x[1], $x[0], $x[2]] <=> [$y[1], $y[0], $y[2]]; });
        $ids = array_column($rows, 5);   // the partner of each row (links on the dashboard)
        $rows = array_map(function ($r) { return array_slice($r, 0, 5); }, $rows);
        $byKind = [];
        foreach ($totals as $k => $v) {
            [$type, $cur] = explode('|', $k);
            $byKind[] = [$kinds[$type], $cur, self::fmt($v, $cur)];
        }
        return ['title' => __('Partner wallets'), 'columns' => [__('Partner'), __('Kind'), __('Currency'), __('Balance'), __('Withdrawals waiting')], 'rows' => $rows, 'ids' => $ids, 'byKind' => $byKind,
            'note' => __('Balances now: what each partner earned (its share of premiums and fund subscriptions) minus claims, refunds, redemptions and withdrawals paid.')];
    }

    /** The period's posted ledger transactions of the admin's currencies. */
    private function postings()
    {
        return array_values(array_filter($this->period('ledger_transactions', 'createdAt'), function ($t) { return $this->cur((string)($t['data']['currency'] ?? '')) && empty($t['data']['demo']); }));
    }

    /** F59: Spideli's income in one posting: [label, amount] or null. */
    public static function commissionOf(array $tx)
    {
        $type = (string)($tx['type'] ?? '');
        $platform = Ledger::platformId((string)($tx['currency'] ?? ''));
        $lines = array_values((array)($tx['lines'] ?? []));
        $toPlatform = function ($from) use ($lines, $platform) { $n = 0; foreach ($lines as $i => $l) { if ($i >= $from && ($l['accountId'] ?? '') === $platform && ($l['direction'] ?? '') === 'credit') { $n += (int)($l['amount'] ?? 0); } } return $n; };
        if (isset(self::COMMISSION_TYPES[$type])) {
            return [self::COMMISSION_TYPES[$type], $toPlatform(0)];
        }
        if (in_array($type, ['insurance_insurer_share', 'partner_insurance_share'], true)) {
            // the share's description carries Spideli's brokerage: "(Spideli brokerage|commission X %: N)"
            if (preg_match('/%: (\d+)\)/', (string)($tx['description'] ?? ''), $m)) {
                return [$type === 'partner_insurance_share' ? 'Insurance brokerage: partner insurers' : 'Insurance brokerage: insurers in the admin', (int)$m[1]];
            }
            return null;
        }
        if (count($lines) >= 3) {
            $fee = $toPlatform(2);
            return $fee > 0 ? [self::FEE_LINE_TYPES[$type] ?? ucfirst(str_replace('_', ' ', $type)), $fee] : null;
        }
        return null;
    }

    /** F59: Spideli's commissions and fees earned in the period, by kind of transaction and currency (reversals deducted). */
    public function commissions()
    {
        $txs = $this->postings();
        $sum = [];
        $originals = [];
        foreach ($txs as $t) {
            if (($t['data']['type'] ?? '') === 'reversal' && !empty($t['data']['reversalOf'])) {
                $originals['ledger_transactions/' . $t['data']['reversalOf']] = true;
            }
        }
        $orig = $originals ? $this->db->getMany(array_keys($originals)) : [];
        foreach ($txs as $t) {
            $d = $t['data'];
            $cur = (string)($d['currency'] ?? '');
            if (($d['type'] ?? '') === 'reversal') {
                $o = $orig['ledger_transactions/' . ($d['reversalOf'] ?? '')] ?? null;
                $c = $o ? self::commissionOf($o['data']) : null;
                if ($c && $c[1] > 0) {
                    $sum[$c[0]][$cur] = ($sum[$c[0]][$cur] ?? 0) - $c[1];
                }
                continue;
            }
            $c = self::commissionOf($d);
            if ($c && $c[1] > 0) {
                $sum[$c[0]][$cur] = ($sum[$c[0]][$cur] ?? 0) + $c[1];
            }
        }
        ksort($sum);
        $rows = $totals = [];
        foreach ($sum as $label => $byCur) {
            foreach ($byCur as $cur => $v) {
                $rows[] = [__($label), $cur, self::fmt($v, $cur)];
                $totals[$cur] = ($totals[$cur] ?? 0) + $v;
            }
        }
        foreach ($totals as $cur => $v) {
            $rows[] = [__('Total'), $cur, self::fmt($v, $cur)];
        }
        return ['title' => __('Admin commissions earned'), 'columns' => [__('From'), __('Currency'), __('Earned')], 'rows' => $rows,
            'note' => __('Spideli\'s share in each posting of the period: the commission and fee lines paid to the admin account, and the brokerage kept on insurance premiums. Reversed postings are deducted.')];
    }

    /** F59: money in and out in the period, and what still waits to be paid. */
    public function flows()
    {
        $groups = ['in' => [__('Money in (top-ups, deposits)'), ['deposit', 'main_wallet_in']], 'out' => [__('Withdrawals'), ['withdrawal', 'main_wallet_out']],
            'toPartners' => [__('Paid into partners\' wallets'), ['partner_insurance_share', 'partner_investment_share']], 'partnerOut' => [__('Partner withdrawals paid'), ['partner_withdrawal']],
            'insurers' => [__('Set aside for insurers in the admin'), ['insurance_insurer_share']]];
        $sum = [];
        foreach ($this->postings() as $t) {
            $d = $t['data'];
            $type = (string)($d['type'] ?? '');
            $cur = (string)($d['currency'] ?? '');
            $amount = (int)(array_values((array)($d['lines'] ?? []))[0]['amount'] ?? 0);
            $first = (string)(array_values((array)($d['lines'] ?? []))[0]['accountId'] ?? '');
            foreach ($groups as $g => [$label, $types]) {
                if (in_array($type, $types, true)) {
                    $sum[$g][$cur] = ($sum[$g][$cur] ?? 0) + $amount;
                }
            }
            if (in_array($type, ['insurance_claim_payout', 'investment_redemption', 'partner_insurance_refund'], true) && strpos($first, 'partner_') === 0) {
                $sum['fromPartners'][$cur] = ($sum['fromPartners'][$cur] ?? 0) + $amount;
            }
        }
        $groups['fromPartners'] = [__('Paid from partners\' wallets (claims, refunds, redemptions)'), []];
        $waitC = $waitP = [];
        foreach ($this->db->query('wallet_operations', [['type', '==', 'withdrawal'], ['status', '==', 'pending']], [], 2000) as $w) {
            $cur = (string)($w['data']['currency'] ?? '');
            $waitC[$cur] = ($waitC[$cur] ?? 0) + (int)($w['data']['total'] ?? $w['data']['amount'] ?? 0);
        }
        foreach ($this->db->query('partner_withdrawals', [['status', '==', 'pending']], [], 2000) as $w) {
            $cur = (string)($w['data']['currency'] ?? '');
            $waitP[$cur] = ($waitP[$cur] ?? 0) + (int)($w['data']['amountMinor'] ?? 0);
        }
        $rows = [];
        foreach ($this->currencies() as $cur) {
            $line = [$cur];
            foreach (array_keys($groups) as $g) {
                $line[] = self::fmt($sum[$g][$cur] ?? 0, $cur);
            }
            $line[] = self::fmt($waitC[$cur] ?? 0, $cur);
            $line[] = self::fmt($waitP[$cur] ?? 0, $cur);
            $rows[] = $line;
        }
        return ['title' => __('Money in and out'), 'columns' => array_merge([__('Currency')], array_column($groups, 0), [__('Customer withdrawals waiting (now)'), __('Partner withdrawals waiting (now)')]),
            'rows' => $rows, 'note' => __('Postings of the period, except the two last columns: the requests still waiting now.')];
    }
}
