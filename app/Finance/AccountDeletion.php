<?php

namespace App\Finance;

/**
 * F30 (client): nothing is deleted while its owner has something unfinished.
 * One check for every account the admin deletes - customer, driver, vendor,
 * company (owner), provider, worker, employee, delivery man - and for a store
 * or a section, which take accounts and orders with them:
 *
 *  - Spideli Finance: money, loans (borrower, lender, guarantor), tontines,
 *    penalties, savings, investments, insurance, financing, cards, payments;
 *  - the main wallet, above or below 0;
 *  - payouts requested and not paid or refused;
 *  - orders, parcels, rentals, rides and bookings not finished, on any side.
 *
 * A company is checked with its drivers, a provider with its workers, a vendor
 * with their stores, a store with its delivery men. Reads only: every source
 * is read for up to 30 accounts at once, in parallel, with the few fields
 * needed (Firestore::queryMany).
 */
class AccountDeletion
{
    public const COLLECTIONS = ['users', 'providers_workers', 'vendors', 'sections'];
    /** An order with another status is in progress (a row without a status is ignored). */
    private const FINISHED = ['Order Completed', 'Order Cancelled', 'Order Rejected', 'Order Delivered', 'Completed', 'Cancelled', 'Rejected'];
    private const PAYOUT_DONE = ['Success', 'Reject', 'Rejected', 'Failed', 'Paid'];
    private const ORDER_WORDS = ['vendor_orders' => 'order(s)', 'parcel_orders' => 'parcel(s)', 'rental_orders' => 'rental(s)', 'rides' => 'ride(s)', 'provider_orders' => 'booking(s)'];
    private const MANY = 60;

    /** Orders and payouts of a person: [collection, field]. */
    private const ORDERS = [
        ['vendor_orders', 'authorID'], ['vendor_orders', 'driverID'], ['vendor_orders', 'driverId'],
        ['parcel_orders', 'authorID'], ['parcel_orders', 'driverID'], ['parcel_orders', 'driverId'],
        ['rental_orders', 'authorID'], ['rental_orders', 'driverID'], ['rental_orders', 'driverId'],
        ['rides', 'authorID'], ['rides', 'driverID'], ['rides', 'driverId'],
        ['provider_orders', 'authorID'], ['provider_orders', 'provider.author'], ['provider_orders', 'workerId'],
    ];
    private const PAYOUTS = [['payouts', 'vendorID'], ['driver_payouts', 'driverID'], ['driver_payouts', 'driverId']];

    private $db;

    public function __construct(Firestore $db)
    {
        $this->db = $db;
    }

    /**
     * ['name' => who, 'blockers' => [text, ...], 'ids' => every account that
     * goes with it (itself included), 'usesFinance' => bool].
     */
    public function check($collection, $id)
    {
        $id = (string)$id;
        if (!in_array($collection, self::COLLECTIONS, true) || !preg_match('/^[A-Za-z0-9_\-:.]{1,128}$/', $id)) {
            throw new FinanceException('invalid', 'This account cannot be checked.');
        }
        $doc = $this->db->get($collection . '/' . $id);
        $d = $doc ? $doc['data'] : [];
        $people = [];   // uid => ['label' => prefix of its blockers, 'wallet' => main wallet]
        $stores = [];   // store id => prefix
        $blockers = [];
        $person = function ($uid, array $data, $label) use (&$people) {
            if (!isset($people[$uid])) {
                $people[$uid] = ['label' => $label, 'wallet' => $data['wallet_amount'] ?? 0];
            }
        };

        if ($collection === 'providers_workers') {
            $person($id, $d, '');
        } elseif ($collection === 'vendors') {
            $stores[$id] = '';
        } elseif ($collection === 'users') {
            $person($id, $d, '');
            $first = ['stores' => ['vendors', [['author', '==', $id]], self::MANY, ['title', 'name']]];
            if (!empty($d['isOwner'])) {
                $first['drivers'] = ['users', [['ownerId', '==', $id]], self::MANY, ['firstName', 'lastName', 'email', 'wallet_amount']];
            }
            if (($d['role'] ?? '') === 'provider') {
                $first['workers'] = ['providers_workers', [['providerId', '==', $id]], self::MANY, ['firstName', 'lastName', 'email']];
            }
            foreach ($this->db->queryMany($first) as $kind => $rows) {
                foreach ($rows as $r) {
                    if ($kind === 'stores') {
                        $stores[$r['id']] = self::name($r['data'], $r['id']) . ': ';
                    } elseif ($r['id'] !== $id) {
                        $person($r['id'], $r['data'], self::name($r['data'], $r['id']) . ': ');
                    }
                }
            }
        } else {
            $rows = $this->db->queryMany(['s' => ['vendors', [['section_id', '==', $id]], self::MANY + 1, ['title', 'name', 'author']]])['s'];
            if (count($rows) > self::MANY) {
                return ['name' => self::name($d, $id), 'blockers' => ['More than ' . self::MANY . ' stores belong to it: delete them first.'], 'ids' => [$id], 'usesFinance' => false];
            }
            $owners = [];
            foreach ($rows as $r) {
                $stores[$r['id']] = self::name($r['data'], $r['id']) . ': ';
                if (preg_match('/^[A-Za-z0-9_\-:.]{1,128}$/', (string)($r['data']['author'] ?? ''))) {
                    $owners['users/' . $r['data']['author']] = true;
                }
            }
            foreach ($owners ? $this->db->getMany(array_keys($owners)) : [] as $o) {
                if ($o) {
                    $person($o['id'], $o['data'], self::name($o['data'], $o['id']) . ': ');
                }
            }
        }

        // a store takes its own delivery men with it
        $q = [];
        foreach (array_chunk(array_map('strval', array_keys($stores)), 30) as $i => $chunk) {
            $q[$i] = ['users', [['vendorID', 'in', $chunk]], 500, ['firstName', 'lastName', 'email', 'role', 'vendorID', 'wallet_amount']];
        }
        foreach ($q ? $this->db->queryMany($q) : [] as $rows) {
            foreach ($rows as $r) {
                if (($r['data']['role'] ?? '') === 'driver') {
                    $person($r['id'], $r['data'], ($stores[$r['data']['vendorID']] ?? '') . self::name($r['data'], $r['id']) . ': ');
                }
            }
        }

        [$of, $uses] = $this->people($people);
        $ofStores = $this->stores(array_map('strval', array_keys($stores)));
        foreach ($people as $uid => $p) {
            foreach ($of[$uid] as $b) {
                $blockers[] = $p['label'] . $b;
            }
        }
        foreach ($stores as $sid => $label) {
            foreach ($ofStores[$sid] as $b) {
                $blockers[] = $label . $b;
            }
        }
        return ['name' => self::name($d, $id), 'blockers' => array_values(array_unique($blockers)),
            'ids' => array_values(array_unique(array_merge([$id], array_map('strval', array_keys($people)), array_map('strval', array_keys($stores))))), 'usesFinance' => $uses];
    }

    public static function name(array $d, $fallback)
    {
        return trim(($d['firstName'] ?? '') . ' ' . ($d['lastName'] ?? '')) ?: (string)($d['title'] ?? ($d['name'] ?? ($d['email'] ?? $fallback)));
    }

    /* ---------------------------------------------------------------- sources */

    /**
     * Spideli Finance: key => [collection, field, fields, is the field a list?,
     * function (row) => blocker or null]. A function of null = only tells the
     * person used Finance.
     */
    private static function finance()
    {
        $in = function (array $statuses, $text) {
            return function (array $r) use ($statuses, $text) { return in_array($r['status'] ?? '', $statuses, true) ? (is_callable($text) ? $text($r) : $text) : null; };
        };
        $notIn = function (array $done, $text) {
            return function (array $r) use ($done, $text) { $s = (string)($r['status'] ?? ''); return $s !== '' && !in_array($s, $done, true) ? $text : null; };
        };
        $loanOpen = ['guarantor_pending', 'submitted', 'under_review', 'voting', 'funding', 'agreement_pending', 'active', 'overdue', 'defaulted'];
        return [
            'accounts' => ['financial_accounts', 'userId', ['balance', 'currency', 'kind'], false, function (array $r) {
                return (int)($r['balance'] ?? 0) > 0
                    ? (($r['kind'] ?? '') === 'pocket' ? 'A pocket of their Finance wallet' : 'Their Finance wallet') . ' holds ' . Money::format((int)$r['balance'], $r['currency'] ?? '') . ': pay it out first.' : null;
            }],
            'withdrawals' => ['wallet_operations', 'userId', ['status'], false, $in(['pending'], 'A withdrawal is waiting to be paid.')],
            'transfers' => ['money_transfers', 'senderId', ['status'], false, $in(['processing'], 'An external transfer is waiting to be paid.')],
            'bills' => ['utility_payment_requests', 'userId', ['status'], false, $in(['processing'], 'A bill payment is waiting to be paid.')],
            'penalties' => ['tontine_penalties', 'userId', ['status'], false, $in(['owed'], 'They owe a tontine penalty.')],
            'savingsOut' => ['savings_withdrawals', 'userId', ['status'], false, $in(['requested'], 'A savings withdrawal is waiting.')],
            'topups' => ['finance_topups', 'userId', ['status'], false, function (array $r) {
                return ['paying' => 'A top-up is being paid.', 'paid_not_credited' => 'A top-up was paid and not credited.'][$r['status'] ?? ''] ?? null;
            }],
            'loans' => ['loan_applications', 'borrowerId', ['status'], false, $in($loanOpen, function (array $r) { return 'They have a loan still open (' . $r['status'] . ').'; })],
            'lender' => ['loan_applications', 'lenderIds', ['status'], true, $in(['funding', 'agreement_pending', 'active', 'overdue'], 'They lent money in a loan still open.')],
            'guarantor' => ['loan_applications', 'guarantor.userId', ['status', 'guarantor.status'], false, function (array $r) use ($loanOpen) {
                return ($r['guarantor']['status'] ?? '') === 'accepted' && in_array($r['status'] ?? '', $loanOpen, true) ? 'They are the guarantor of a loan still open.' : null;
            }],
            // F35: what a guarantor paid for them
            'guarantorDebt' => ['loan_guarantor_debts', 'borrowerId', ['status'], false, $in(['owed'], 'They owe money to the guarantor who paid their loan.')],
            'tontines' => ['tontines', 'memberIds', ['status', 'name'], true, $in(['forming', 'active', 'suspended'], function (array $r) { return 'They are a member of the tontine "' . ($r['name'] ?? '') . '".'; })],
            'savings' => ['savings_goals', 'memberIds', ['status', 'name', 'savedAmount'], true, function (array $r) {
                return ($r['status'] ?? '') !== 'cancelled' && (int)($r['savedAmount'] ?? 0) > 0 ? 'The savings goal "' . ($r['name'] ?? '') . '" still holds money.' : null;
            }],
            'holdings' => ['investment_holdings', 'userId', ['units', 'fundName'], false, function (array $r) {
                return (float)($r['units'] ?? 0) > 0 ? 'They hold units of ' . ($r['fundName'] ?? 'a fund') . '.' : null;
            }],
            'investIn' => ['investment_subscriptions', 'userId', ['status'], false, $notIn(['completed', 'rejected', 'cancelled', 'failed', 'refunded'], 'An investment order is not finished.')],
            'investOut' => ['investment_redemptions', 'userId', ['status'], false, $notIn(['settled', 'completed', 'rejected', 'cancelled', 'failed'], 'An investment withdrawal is not finished.')],
            'policies' => ['insurance_policies', 'userId', ['status', 'productName'], false, $in(['pending_activation', 'active', 'renewal_due', 'cancellation_requested'],
                function (array $r) { return 'Their ' . ($r['productName'] ?? 'insurance') . ' policy is still running.'; })],
            'claims' => ['insurance_claims', 'userId', ['status'], false, $notIn(['paid', 'rejected', 'closed', 'cancelled'], 'An insurance claim is not finished.')],
            'financing' => ['financing_applications', 'ownerId', ['status'], false, $notIn(['closed', 'rejected', 'cancelled', 'draft'], 'A project financing request is not finished.')],
            'cards' => ['virtual_cards', 'userId', ['status'], false, $notIn(['terminated', 'closed', 'failed', 'rejected'], 'They have a virtual card.')],
            'kyc' => ['kyc_applications', 'userId', ['status'], false, null],
        ];
    }

    /** [uid => blockers, somebody used Finance] for people [uid => ['wallet' =>]]. */
    private function people(array $people)
    {
        $ids = array_map('strval', array_keys($people));
        $out = array_fill_keys($ids, []);
        if (!$ids) {
            return [$out, false];
        }
        $finance = self::finance();
        $q = [];
        foreach (array_chunk($ids, 30) as $i => $chunk) {
            foreach ($finance as $k => [$collection, $field, $fields, $list]) {
                $q["f|$k|$i"] = [$collection, [[$field, $list ? 'array-contains-any' : 'in', $chunk]], 3000, array_merge($fields, [$field])];
            }
            foreach (self::ORDERS as $k => [$collection, $field]) {
                $q["o|$k|$i"] = [$collection, [[$field, 'in', $chunk]], 5000, ['status', $field]];
            }
            foreach (self::PAYOUTS as $k => [$collection, $field]) {
                $q["p|$k|$i"] = [$collection, [[$field, 'in', $chunk]], 3000, ['paymentStatus', $field]];
            }
        }
        $uses = false;
        $open = [];      // uid => collection => order ids
        $payouts = [];   // uid => payout ids
        foreach ($this->db->queryMany($q) as $key => $rows) {
            [$type, $k] = explode('|', $key);
            foreach ($rows as $r) {
                $d = $r['data'];
                $field = $type === 'f' ? $finance[$k][1] : ($type === 'o' ? self::ORDERS[$k][1] : self::PAYOUTS[$k][1]);
                $owners = array_values(array_intersect(array_map('strval', array_filter((array)self::at($d, $field), 'is_scalar')), $ids));
                if ($type === 'f') {
                    $uses = true;
                    $text = $finance[$k][4] ? $finance[$k][4]($d) : null;
                    foreach ($text === null ? [] : $owners as $uid) {
                        $out[$uid][] = $text;
                    }
                } elseif ($type === 'o') {
                    $s = (string)($d['status'] ?? '');
                    foreach ($s !== '' && !in_array($s, self::FINISHED, true) ? $owners : [] as $uid) {
                        $open[$uid][self::ORDERS[$k][0]][$r['id']] = true;
                    }
                } elseif (self::payoutOpen($d)) {
                    foreach ($owners as $uid) {
                        $payouts[$uid][self::PAYOUTS[$k][0] . $r['id']] = true;
                    }
                }
            }
        }
        foreach ($people as $uid => $p) {
            $out[$uid] = array_values(array_unique(array_merge($out[$uid], self::wallet($p['wallet']), self::payoutText(count($payouts[$uid] ?? [])), self::orderTexts($open[$uid] ?? []))));
        }
        return [$out, $uses];
    }

    /** [store id => blockers]: its orders and payouts. */
    private function stores(array $ids)
    {
        $out = array_fill_keys($ids, []);
        $q = [];
        foreach (array_chunk($ids, 30) as $i => $chunk) {
            $q["o|$i"] = ['vendor_orders', [['vendorID', 'in', $chunk]], 10000, ['status', 'vendorID']];
            $q["p|$i"] = ['payouts', [['vendorID', 'in', $chunk]], 5000, ['paymentStatus', 'vendorID']];
        }
        $open = [];
        $payouts = [];
        foreach ($q ? $this->db->queryMany($q) : [] as $key => $rows) {
            foreach ($rows as $r) {
                $sid = (string)($r['data']['vendorID'] ?? '');
                $s = (string)($r['data']['status'] ?? '');
                if ($key[0] === 'o' && $s !== '' && !in_array($s, self::FINISHED, true)) {
                    $open[$sid]['vendor_orders'][$r['id']] = true;
                } elseif ($key[0] === 'p' && self::payoutOpen($r['data'])) {
                    $payouts[$sid][$r['id']] = true;
                }
            }
        }
        foreach ($ids as $sid) {
            $out[$sid] = array_merge(self::orderTexts($open[$sid] ?? []), self::payoutText(count($payouts[$sid] ?? [])));
        }
        return $out;
    }

    /* ----------------------------------------------------------------- texts */

    private static function wallet($value)
    {
        $amount = round((float)$value, 2);
        if ($amount > 0) {
            return ['Their Spideli wallet holds ' . $amount . ': pay it out first.'];
        }
        return $amount < 0 ? ['Their Spideli wallet is at ' . $amount . ': they owe Spideli, settle it first.'] : [];
    }

    private static function payoutOpen(array $d)
    {
        $s = (string)($d['paymentStatus'] ?? '');
        return $s !== '' && !in_array($s, self::PAYOUT_DONE, true);
    }

    private static function payoutText($n)
    {
        return $n ? [$n . ' payout request(s) still waiting: pay or refuse them first.'] : [];
    }

    private static function orderTexts(array $open)
    {
        $out = [];
        foreach ($open as $collection => $rows) {
            $out[] = count($rows) . ' ' . self::ORDER_WORDS[$collection] . ' still in progress (' . implode(', ', array_slice(array_keys($rows), 0, 3)) . (count($rows) > 3 ? ', ...' : '') . ').';
        }
        return $out;
    }

    /** The value at a dotted field ("provider.author"). */
    private static function at(array $d, $field)
    {
        foreach (explode('.', $field) as $part) {
            $d = is_array($d) ? ($d[$part] ?? null) : null;
        }
        return $d;
    }
}
