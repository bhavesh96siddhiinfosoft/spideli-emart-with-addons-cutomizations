<?php

namespace App\Finance;

use Illuminate\Support\Facades\Http;

/**
 * F47 (client, 7 Dec 2026): exchange rates fetched automatically from fxapi.app (free, no key, updated every 5 min).
 *
 * Every hour (finance:rates, when turned on) and on "Fetch now", the panel reads the currency pairs the finance regions
 * need - every two of a wallet's convertible currencies (convert.currencies, when conversion is on) and the base with each
 * quoted currency of the exchange rate screen (intelligence exchangeRates, when on) - and posts one snapshot per pair in
 * exchange_rate_snapshots, as a hand-posted rate (source "fxapi.app", kind indicative, observedAt = fxapi.app's time).
 * The app keeps converting at the newest rate of a pair or its inverse; it never calls fxapi.app.
 *
 * - One direction per pair: the direction already posted, else the one whose rate is 1 or more (1 EUR = 655.96 XAF).
 * - A pair marked fixed (an official peg, exchange_rate_fixed) is left alone, in both directions.
 * - A rate is not posted when fxapi.app's time is over 24 h old, or when it moved more than 20 % from the pair's rate of
 *   the last 7 days (a wrong rate would convert money wrongly): it is listed as a problem; the admin can post one by hand.
 * - The state (on / off, last run) is the staff-only exchange_rate_feed/fxapi. Missing = off.
 */
class FxFeed
{
    public const SOURCE = 'fxapi.app';
    public const URL = 'https://fxapi.app/api/';
    public const STATE = 'exchange_rate_feed/fxapi';
    public const MAX_JUMP = 0.20;
    public const JUMP_DAYS = 7;
    public const MAX_SOURCE_AGE_HOURS = 24;

    private $db;
    private $bases = [];

    public function __construct(Firestore $db)
    {
        $this->db = $db;
    }

    public function state()
    {
        $doc = $this->db->get(self::STATE);
        return $doc ? $doc['data'] : [];
    }

    public function enabled()
    {
        return ($this->state()['enabled'] ?? false) === true;
    }

    /** Turns the hourly fetch on or off (from the panel: audited). */
    public function setEnabled($on, $by)
    {
        $before = ['enabled' => $this->enabled()];
        $this->db->batch([
            $this->db->write('merge', self::STATE, ['enabled' => (bool)$on, 'changedBy' => (string)$by, 'changedAt' => Value::serverTimestamp()]),
            Audit::write($this->db, $on ? 'content.rate_feed_on' : 'content.rate_feed_off', 'exchange_rate_feed', 'fxapi', $before, ['enabled' => (bool)$on]),
        ]);
    }

    /** The finance regions: id => data. */
    private function financeRegions()
    {
        return array_filter((new Regions($this->db))->all(), function ($r) { return !empty($r['financeEnabled']); });
    }

    /**
     * The pairs the finance regions need, one key per two currencies (alphabetical "A|B" => [A, B]), with the regions
     * that need them.
     */
    public function neededPairs()
    {
        $regions = new Regions($this->db);
        $pairs = [];
        $add = function ($a, $b, $why) use (&$pairs) {
            $a = strtoupper(trim((string)$a));
            $b = strtoupper(trim((string)$b));
            if (!Money::isCurrency($a) || !Money::isCurrency($b) || $a === $b) {
                return;
            }
            $k = strcmp($a, $b) < 0 ? "$a|$b" : "$b|$a";
            $pairs[$k] = $pairs[$k] ?? ['currencies' => explode('|', $k), 'for' => []];
            $pairs[$k]['for'][$why] = true;
        };
        foreach ($this->financeRegions() as $rid => $r) {
            $name = $r['name'] ?? $rid;
            [$wallet] = $regions->moduleSettings('wallet', [$rid]);
            if (!empty($wallet['convert']['enabled'])) {
                $cur = array_values(array_unique((array)($wallet['convert']['currencies'] ?? [])));
                for ($i = 0; $i < count($cur); $i++) {
                    for ($j = $i + 1; $j < count($cur); $j++) {
                        $add($cur[$i], $cur[$j], $name . ': ' . __('conversion'));
                    }
                }
            }
            [$intel] = $regions->moduleSettings('intelligence', [$rid]);
            if (!empty($intel['exchangeRates']['enabled']) && !empty($intel['exchangeRates']['base'])) {
                foreach ((array)($intel['exchangeRates']['quotes'] ?? []) as $q) {
                    $add($intel['exchangeRates']['base'], $q, $name . ': ' . __('exchange rates'));
                }
            }
        }
        ksort($pairs);
        foreach ($pairs as &$p) {
            $p['for'] = array_keys($p['for']);
        }
        return $pairs;
    }

    /** The strictest convert.maxRateAgeHours of the finance regions (default 48). */
    public function maxRateAge()
    {
        $regions = new Regions($this->db);
        $min = null;
        foreach ($this->financeRegions() as $rid => $r) {
            [$wallet] = $regions->moduleSettings('wallet', [$rid]);
            $h = (int)($wallet['convert']['maxRateAgeHours'] ?? 0);
            $min = min($min ?? PHP_INT_MAX, $h > 0 ? $h : 48);
        }
        return $min ?? 48;
    }

    /** Active fixed pairs: "A_B" => data. */
    private function fixedPairs()
    {
        $out = [];
        foreach ($this->db->query('exchange_rate_fixed', [], [], 200) as $f) {
            if (($f['data']['active'] ?? true) !== false && (float)($f['data']['rate'] ?? 0) > 0) {
                $out[$f['id']] = $f['data'];
            }
        }
        return $out;
    }

    /** The newest rate of a pair or its inverse, as [pair, data] or null. */
    private static function newest(array $latest, $a, $b)
    {
        $best = null;
        foreach ([Content::pair($a, $b), Content::pair($b, $a)] as $p) {
            if (!isset($latest[$p])) {
                continue;
            }
            $at = $latest[$p]['observedAt'] ?? null;
            if ($best === null || ($at instanceof \DateTimeInterface && (!($best[1]['observedAt'] ?? null) instanceof \DateTimeInterface || $at > $best[1]['observedAt']))) {
                $best = [$p, $latest[$p]];
            }
        }
        return $best;
    }

    /**
     * Each needed pair with its newest usable rate: "A|B" => [currencies, for, pair, rate, observedAt, source, fixed, state]
     * with state ok / soon (less than 12 h left) / old / missing.
     */
    public function health(array $latest = null, \DateTimeImmutable $now = null)
    {
        $now = $now ?: new \DateTimeImmutable();
        $latest = $latest ?? (new Content($this->db))->latestRates();
        $fixed = $this->fixedPairs();
        $max = $this->maxRateAge();
        $out = [];
        foreach ($this->neededPairs() as $k => $p) {
            [$a, $b] = $p['currencies'];
            $n = self::newest($latest, $a, $b);
            $at = $n ? ($n[1]['observedAt'] ?? null) : null;
            $state = 'missing';
            if ($at instanceof \DateTimeInterface) {
                $age = ($now->getTimestamp() - $at->getTimestamp()) / 3600;
                $state = $age > $max ? 'old' : ($age > max($max - 12, $max / 2) ? 'soon' : 'ok');
            }
            $out[$k] = $p + ['pair' => $n ? $n[0] : '', 'rate' => $n ? ($n[1]['rate'] ?? null) : null, 'observedAt' => $at,
                'source' => $n ? ($n[1]['source'] ?? '') : '', 'fixed' => isset($fixed[Content::pair($a, $b)]) || isset($fixed[Content::pair($b, $a)]), 'state' => $state];
        }
        return $out;
    }

    /** fxapi.app's rates from one currency: [observedAt, [code => rate]]. Throws FinanceException. */
    private function base($from)
    {
        if (!array_key_exists($from, $this->bases)) {
            try {
                $res = Http::timeout(15)->acceptJson()->get(self::URL . rawurlencode($from) . '.json');
                $body = $res->successful() ? $res->json() : null;
                if (!is_array($body) || strtoupper((string)($body['base'] ?? '')) !== $from || !is_array($body['rates'] ?? null)) {
                    throw new FinanceException('invalid', 'fxapi.app answered without rates for ' . $from . ($res->successful() ? '' : ' (HTTP ' . $res->status() . ')') . '.');
                }
                $at = null;
                try {
                    $at = isset($body['timestamp']) ? new \DateTimeImmutable((string)$body['timestamp']) : null;
                } catch (\Exception $e) {
                    $at = null;
                }
                if (!$at) {
                    throw new FinanceException('invalid', 'fxapi.app gave no time for the rates of ' . $from . '.');
                }
                $this->bases[$from] = [$at, array_change_key_case($body['rates'], CASE_UPPER)];
            } catch (FinanceException $e) {
                $this->bases[$from] = $e;
            } catch (\Throwable $e) {
                $this->bases[$from] = new FinanceException('invalid', 'fxapi.app could not be reached for ' . $from . '.');
            }
        }
        if ($this->bases[$from] instanceof FinanceException) {
            throw $this->bases[$from];
        }
        return $this->bases[$from];
    }

    /** One rate from fxapi.app: [rate, observedAt]. */
    private function fetch($from, $to)
    {
        [$at, $rates] = $this->base($from);
        $r = $rates[$to] ?? null;
        if (!is_numeric($r) || (float)$r <= 0) {
            throw new FinanceException('invalid', 'fxapi.app has no rate for ' . $from . ' → ' . $to . '.');
        }
        return [(float)$r, $at];
    }

    /**
     * fxapi.app gives 6 decimals (1 XAF = 0.001524 EUR): a rate below 1 is taken as 1 / the inverse rate when fxapi.app
     * has it (1 / 655.957049), which keeps its precision.
     */
    private function precise($from, $to)
    {
        [$rate, $at] = $this->fetch($from, $to);
        if ($rate < 1) {
            try {
                [$inv, $at2] = $this->fetch($to, $from);
                if ($inv >= 1) {
                    return [1 / $inv, $at2];
                }
            } catch (FinanceException $e) {
                // keep the direct rate
            }
        }
        return [$rate, $at];
    }

    /**
     * Fetches and posts the needed pairs. $manual = "Fetch now" (runs even when off, audited); the hourly run does
     * nothing when the feed is off. Returns [status, posted pairs, problems, skipped fixed pairs].
     */
    public function run($manual = false, $by = 'job:fxapi', \DateTimeImmutable $now = null)
    {
        $now = $now ?: new \DateTimeImmutable();
        if (!$manual && !$this->enabled()) {
            return ['status' => 'off', 'posted' => [], 'problems' => [], 'fixed' => []];
        }
        $this->bases = [];
        $latest = (new Content($this->db))->latestRates();
        $fixed = $this->fixedPairs();
        $writes = [];
        $posted = [];
        $problems = [];
        $skippedFixed = [];
        $needed = $this->neededPairs();
        foreach ($needed as $p) {
            [$a, $b] = $p['currencies'];
            if (isset($fixed[Content::pair($a, $b)]) || isset($fixed[Content::pair($b, $a)])) {
                $skippedFixed[] = isset($fixed[Content::pair($a, $b)]) ? Content::pair($a, $b) : Content::pair($b, $a);
                continue;
            }
            try {
                $prev = self::newest($latest, $a, $b);
                if ($prev) {   // keep the direction already posted
                    [$from, $to] = explode('_', $prev[0]);
                    [$rate, $at] = $this->precise($from, $to);
                } else {
                    [$rate, $at] = $this->fetch($a, $b);
                    [$from, $to] = [$a, $b];
                    if ($rate < 1) {   // readable direction: 1 EUR = 655.96 XAF, not 1 XAF = 0.0015 EUR
                        [$from, $to] = [$b, $a];
                        try {
                            [$rate, $at] = $this->fetch($b, $a);
                        } catch (FinanceException $e) {
                            $rate = 1 / $rate;
                        }
                    }
                }
                if ($at > $now->modify('+10 minutes')) {
                    $at = $now;
                }
                if ($at < $now->modify('-' . self::MAX_SOURCE_AGE_HOURS . ' hours')) {
                    throw new FinanceException('invalid', 'fxapi.app\'s rate for ' . $from . ' → ' . $to . ' is over 24 h old: not posted.');
                }
                if ($prev) {
                    $prevAt = $prev[1]['observedAt'] ?? null;
                    $prevRate = (float)($prev[1]['rate'] ?? 0);
                    if ($prev[0] !== Content::pair($from, $to) && $prevRate > 0) {
                        $prevRate = 1 / $prevRate;
                    }
                    if ($prevRate > 0 && $prevAt instanceof \DateTimeInterface && $prevAt > $now->modify('-' . self::JUMP_DAYS . ' days')
                        && abs($rate / $prevRate - 1) > self::MAX_JUMP) {
                        throw new FinanceException('invalid', 'fxapi.app\'s rate for ' . $from . ' → ' . $to . ' (' . self::show($rate) . ') moved more than 20 % from '
                            . self::show($prevRate) . ': not posted. Check it and post the rate by hand if it is right.');
                    }
                }
                $writes[] = $this->db->write('create', 'exchange_rate_snapshots/' . Money::random(20), ['from' => $from, 'to' => $to, 'pair' => Content::pair($from, $to),
                    'rate' => $rate, 'source' => self::SOURCE, 'kind' => 'indicative', 'observedAt' => \DateTimeImmutable::createFromInterface($at), 'createdBy' => $by]);
                $posted[Content::pair($from, $to)] = $rate;
            } catch (FinanceException $e) {
                $problems[] = $e->getMessage();
            }
        }
        $todo = count($needed) - count($skippedFixed);
        $status = !$needed ? 'nothing' : ($problems ? ($posted ? 'partial' : 'failed') : 'ok');
        $state = ['lastRunAt' => $now, 'lastStatus' => $status, 'lastPosted' => count($posted), 'lastNeeded' => $todo,
            'lastProblems' => array_slice($problems, 0, 20), 'lastBy' => (string)$by];
        if ($posted) {
            $state['lastOkAt'] = $now;
        }
        $writes[] = $this->db->write('merge', self::STATE, $state);
        if ($manual) {
            $writes[] = Audit::write($this->db, 'content.rate_feed_run', 'exchange_rate_feed', 'fxapi', null,
                ['status' => $status, 'posted' => $posted, 'problems' => $problems, 'fixed' => $skippedFixed]);
        }
        $this->db->batch($writes);
        return ['status' => $status, 'posted' => $posted, 'problems' => $problems, 'fixed' => $skippedFixed];
    }

    public static function show($rate)
    {
        return rtrim(rtrim(number_format((float)$rate, 8, '.', ''), '0'), '.');
    }
}
