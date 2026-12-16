<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Notifier;
use App\Finance\Value;

/**
 * Spideli Commodities (client's document "Features in Spideli", CO1-CO8; answers 16 Dec, docs/CLIENT-ANSWERS-COMMODITIES.txt;
 * plan docs/COMMODITIES-PLAN.md, decisions C1-C13). Customers post in two sections, "Available" and "Needs", a product (raw
 * material) or a service; the operator checks each item, receives the interests (proposed price seen only by the operator),
 * makes the connection and settles. No contact detail is ever shown to the other side (C7).
 *
 *   sections/{id}              serviceTypeFlag "commodities-service"
 *   com_categories/{id}        name, active, order
 *   com_products/{id}          name, categoryId, units [..], active
 *   com_settings/{regionId}    feeType fixed | percent, feeValue, validityDays
 *   com_items/{id}             code CMD-000123, section available | needs, kind product | service, title, description,
 *                              productId, productName, quantity, unit, quality, price, priceOnRequest, lookingFor, photos,
 *                              regionId, city, currency, validUntil, ownerId, status (STATUSES), refusedReason, interestCount,
 *                              fee {type, value} (the operator's override for this item), sectionId, createdAt, updatedAt
 *   com_interests/{id}         itemId, userId, price, quantity, message, status new | chosen | declined, createdAt
 *   com_deals/{id}             itemId, interestId, buyerId, sellerId, amount, currency, fee {type, value, amount}, payment
 *                              spideli | outside, status (DEAL_STATUSES), feeReceived, createdAt, paidAt, settledAt
 *   users/{uid}                commoditiesDocumentVerify (Document Management type "commodities", as carpool)
 *
 * Money (C9, C10; the main Spideli wallet, as Real Estate rents and carpool): a deal paid through Spideli is paid by the buyer
 * on spideli.com / in the app (status "paid", the money held); settling credits the seller's wallet with the amount minus the
 * fee (wallet/com_{dealId}_s); cancelling a paid deal refunds the buyer in full (wallet/refund_com_{dealId}). A deal settled
 * outside Spideli leaves the fee owed by the seller until the operator marks it received.
 */
class Commodities
{
    const FLAG = 'commodities-service';
    const SERVICE_NAME = 'Commodities Service';
    const ID = '/^[A-Za-z0-9_-]{1,128}$/';
    const ITEMS = 'com_items';
    const INTERESTS = 'com_interests';
    const DEALS = 'com_deals';
    const PRODUCTS = 'com_products';
    const CATEGORIES = 'com_categories';
    const SETTINGS = 'com_settings';
    const SECTIONS = ['available', 'needs'];
    const KINDS = ['product', 'service'];
    const STATUSES = ['waiting', 'open', 'in_progress', 'settled', 'cancelled', 'expired', 'refused'];
    const FINAL = ['settled', 'cancelled', 'expired', 'refused'];
    const DEAL_STATUSES = ['awaiting_payment', 'agreed', 'paid', 'settled', 'cancelled'];
    const OPEN_DEAL = ['awaiting_payment', 'agreed', 'paid'];
    const FEE_TYPES = ['fixed', 'percent'];
    const SELLER_NOTE = 'Commodities sale';
    const REFUND_NOTE = 'Commodities payment refunded';

    /* ------------------------------------------------------------------ section, settings, reading */

    public static function sections($db)
    {
        $out = [];
        foreach ($db->query('sections', [['serviceTypeFlag', '==', self::FLAG]]) as $r) {
            $out[$r['id']] = (string)($r['data']['name'] ?? $r['id']);
        }
        asort($out);
        return $out;
    }

    public static function currentSection(array $sections)
    {
        $id = (string)($_COOKIE['section_id'] ?? '');
        return ($_COOKIE['service_type'] ?? '') === self::FLAG && isset($sections[$id]) ? $id : '';
    }

    /** The chosen section (when one) and the admin's regions. */
    public static function visible(array $doc, $sectionId, array $allowedRegions)
    {
        if ($sectionId !== '' && ($doc['sectionId'] ?? '') !== '' && $doc['sectionId'] !== $sectionId) {
            return false;
        }
        return !$allowedRegions || in_array($doc['regionId'] ?? '', $allowedRegions, true);
    }

    public static function defaults()
    {
        return ['feeType' => 'percent', 'feeValue' => 0.0, 'validityDays' => 30];
    }

    /** A region's Commodities settings (C9: the default fee; the validity of a new item), with the defaults. */
    public static function settings($db, $regionId)
    {
        $d = preg_match(self::ID, (string)$regionId) ? $db->get(self::SETTINGS . '/' . $regionId) : null;
        return self::cleanSettings($d['data'] ?? []);
    }

    public static function cleanSettings(array $s)
    {
        $def = self::defaults();
        return [
            'feeType' => in_array($s['feeType'] ?? '', self::FEE_TYPES, true) ? $s['feeType'] : $def['feeType'],
            'feeValue' => is_numeric($s['feeValue'] ?? null) && $s['feeValue'] >= 0 ? (float)$s['feeValue'] : $def['feeValue'],
            'validityDays' => is_numeric($s['validityDays'] ?? null) && $s['validityDays'] >= 1 ? (int)$s['validityDays'] : $def['validityDays'],
        ];
    }

    public static function state(array $item)
    {
        return in_array($item['status'] ?? '', self::STATUSES, true) ? $item['status'] : 'waiting';
    }

    public static function dealState(array $deal)
    {
        return in_array($deal['status'] ?? '', self::DEAL_STATUSES, true) ? $deal['status'] : 'agreed';
    }

    public static function round($v, $currency)
    {
        return round((float)$v, in_array(strtoupper((string)$currency), ['XAF', 'XOF', 'GNF', 'RWF'], true) ? 0 : 2);
    }

    /** The fee on an amount (C9): fixed, or a % of it; never above the amount, never below 0. */
    public static function fee($amount, $type, $value, $currency)
    {
        $amount = max(0, (float)$amount);
        $f = $type === 'fixed' ? (float)$value : $amount * (float)$value / 100;
        return self::round(max(0, min($amount, $f)), $currency);
    }

    /** The fee rule for an item: the operator's override on the item, else the region's default. ['type', 'value'] */
    public static function feeRule($db, array $item)
    {
        $o = is_array($item['fee'] ?? null) ? $item['fee'] : [];
        if (in_array($o['type'] ?? '', self::FEE_TYPES, true) && is_numeric($o['value'] ?? null)) {
            return ['type' => $o['type'], 'value' => (float)$o['value'], 'override' => true];
        }
        $s = self::settings($db, $item['regionId'] ?? '');
        return ['type' => $s['feeType'], 'value' => $s['feeValue'], 'override' => false];
    }

    /** Who is the buyer and who the seller of a deal (C2): an "Available" item is sold by its owner; a "Needs" item bought. */
    public static function sides(array $item, array $interest)
    {
        $owner = (string)($item['ownerId'] ?? '');
        $other = (string)($interest['userId'] ?? '');
        return ($item['section'] ?? '') === 'needs' ? [$owner, $other] : [$other, $owner];   // [buyer, seller]
    }

    /** The item's open deal (awaiting payment, agreed or paid), or null. [id, data] */
    public static function openDeal($db, $itemId)
    {
        foreach ($db->query(self::DEALS, [['itemId', '==', (string)$itemId]], [], 50) as $r) {
            if (in_array($r['data']['status'] ?? '', self::OPEN_DEAL, true)) {
                return [$r['id'], $r['data']];
            }
        }
        return null;
    }

    /* ------------------------------------------------------------------ the operator's actions on an item */

    /**
     * Changes an item's status (C8): approve (waiting -> open, validity from the settings when none), refuse (waiting, with a
     * reason), progress (open -> in progress), reopen (in progress -> open, no open deal), cancel (not final; an open deal is
     * cancelled and refunded first, see cancelDeal), extend (open / expired -> open until a later date). Returns the new status
     * or throws \RuntimeException(text key).
     */
    public static function changeItem(Firestore $db, $itemId, $action, array $in, $by, \DateTimeInterface $now = null)
    {
        $now = $now ?: new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $doc = preg_match(self::ID, (string)$itemId) ? $db->get(self::ITEMS . '/' . $itemId) : null;
        if (!$doc) {
            throw new \RuntimeException('com_not_found');
        }
        $item = $doc['data'];
        $st = self::state($item);
        $upd = ['updatedAt' => Value::serverTimestamp()];
        switch ($action) {
            case 'approve':
                if ($st !== 'waiting') {
                    throw new \RuntimeException('com_err_state');
                }
                $upd += ['status' => 'open', 'checkedBy' => (string)$by, 'checkedAt' => Value::serverTimestamp(), 'publishedAt' => Value::serverTimestamp()];
                $until = $item['validUntil'] ?? null;
                if (!$until instanceof \DateTimeInterface || $until <= $now) {
                    $days = self::settings($db, $item['regionId'] ?? '')['validityDays'];
                    $upd['validUntil'] = \DateTimeImmutable::createFromInterface($now)->modify('+' . $days . ' days');
                }
                break;
            case 'refuse':
                $reason = mb_substr(trim((string)($in['reason'] ?? '')), 0, 300);
                if ($st !== 'waiting') {
                    throw new \RuntimeException('com_err_state');
                }
                if ($reason === '') {
                    throw new \RuntimeException('com_err_reason');
                }
                $upd += ['status' => 'refused', 'refusedReason' => $reason, 'checkedBy' => (string)$by, 'checkedAt' => Value::serverTimestamp()];
                break;
            case 'progress':
                if ($st !== 'open') {
                    throw new \RuntimeException('com_err_state');
                }
                $upd['status'] = 'in_progress';
                break;
            case 'reopen':
                if ($st !== 'in_progress' || self::openDeal($db, $itemId)) {
                    throw new \RuntimeException('com_err_state');
                }
                $upd['status'] = 'open';
                break;
            case 'cancel':
                if (in_array($st, self::FINAL, true)) {
                    throw new \RuntimeException('com_err_state');
                }
                if ($open = self::openDeal($db, $itemId)) {
                    self::cancelDeal($db, $open[0], (string)($in['reason'] ?? ''), $by);
                }
                $upd += ['status' => 'cancelled', 'cancelledBy' => 'operator', 'cancelReason' => mb_substr(trim((string)($in['reason'] ?? '')), 0, 300),
                    'cancelledAt' => Value::serverTimestamp()];
                break;
            case 'extend':
                $d = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)($in['validUntil'] ?? ''), new \DateTimeZone('UTC'));
                if (!in_array($st, ['open', 'expired', 'in_progress'], true)) {
                    throw new \RuntimeException('com_err_state');
                }
                if (!$d || $d->format('Y-m-d') !== (string)$in['validUntil'] || $d->setTime(23, 59, 59) <= $now) {
                    throw new \RuntimeException('com_err_date');
                }
                $upd += ['validUntil' => $d->setTime(23, 59, 59), 'status' => $st === 'expired' ? 'open' : $st];
                break;
            case 'fee':   // the operator's fee for this item (C9); empty = the region's default
                $type = (string)($in['feeType'] ?? '');
                $value = trim((string)($in['feeValue'] ?? ''));
                if ($type === '' && $value === '') {
                    $upd['fee'] = null;
                    break;
                }
                if (!in_array($type, self::FEE_TYPES, true) || !is_numeric($value) || $value < 0 || ($type === 'percent' && $value > 100)) {
                    throw new \RuntimeException('com_err_fee');
                }
                $upd['fee'] = ['type' => $type, 'value' => (float)$value];
                break;
            default:
                throw new \RuntimeException('com_not_found');
        }
        $db->batch([$db->write('update', self::ITEMS . '/' . $itemId, $upd)]);
        return $upd['status'] ?? $st;
    }

    /* ------------------------------------------------------------------ deals and money (C9, C10) */

    /**
     * The operator makes a deal from one interest: the agreed amount, the fee (the item's rule), payment through Spideli (the
     * buyer then pays it; "awaiting payment") or outside ("agreed"). One open deal per item; the item goes in progress, the
     * interest "chosen". Returns the deal id.
     */
    public static function makeDeal(Firestore $db, $itemId, $interestId, $amount, $payment, $by)
    {
        $item = preg_match(self::ID, (string)$itemId) ? $db->get(self::ITEMS . '/' . $itemId) : null;
        $int = preg_match(self::ID, (string)$interestId) ? $db->get(self::INTERESTS . '/' . $interestId) : null;
        if (!$item || !$int || (string)($int['data']['itemId'] ?? '') !== (string)$itemId) {
            throw new \RuntimeException('com_not_found');
        }
        if (!in_array(self::state($item['data']), ['open', 'in_progress'], true) || self::openDeal($db, $itemId)) {
            throw new \RuntimeException('com_err_state');
        }
        if (!in_array($payment, ['spideli', 'outside'], true)) {
            throw new \RuntimeException('com_err_payment');
        }
        $cur = (string)($item['data']['currency'] ?? '');
        if (!is_numeric($amount) || $amount <= 0 || $amount > 1e12) {
            throw new \RuntimeException('com_err_amount');
        }
        $amount = self::round($amount, $cur);
        [$buyer, $seller] = self::sides($item['data'], $int['data']);
        if (!preg_match(self::ID, $buyer) || !preg_match(self::ID, $seller) || $buyer === $seller) {
            throw new \RuntimeException('com_err_sides');
        }
        $rule = self::feeRule($db, $item['data']);
        $fee = self::fee($amount, $rule['type'], $rule['value'], $cur);
        $id = 'cmdd_' . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(6));
        $now = Value::serverTimestamp();
        $db->batch([
            $db->write('create', self::DEALS . '/' . $id, ['id' => $id, 'itemId' => (string)$itemId, 'itemCode' => (string)($item['data']['code'] ?? ''),
                'interestId' => (string)$interestId, 'buyerId' => $buyer, 'sellerId' => $seller, 'amount' => $amount, 'currency' => $cur,
                'fee' => ['type' => $rule['type'], 'value' => $rule['value'], 'amount' => $fee], 'payment' => $payment,
                'status' => $payment === 'spideli' ? 'awaiting_payment' : 'agreed', 'feeReceived' => false, 'regionId' => (string)($item['data']['regionId'] ?? ''),
                'sectionId' => (string)($item['data']['sectionId'] ?? ''), 'createdBy' => (string)$by, 'createdAt' => $now, 'updatedAt' => $now]),
            $db->write('update', self::ITEMS . '/' . $itemId, ['status' => 'in_progress', 'updatedAt' => $now]),
            $db->write('update', self::INTERESTS . '/' . $interestId, ['status' => 'chosen', 'updatedAt' => $now]),
        ]);
        return $id;
    }

    /**
     * Settles a deal: through Spideli it must be paid (the money held): the seller's wallet gets the amount minus the fee, once
     * (wallet/com_{dealId}_s); outside, the fee stays owed by the seller. The item becomes settled. Returns what the seller got.
     */
    public static function settleDeal(Firestore $db, $dealId, $by)
    {
        return $db->transaction(function ($t) use ($dealId, $by) {
            $doc = $t->get(self::DEALS . '/' . $dealId);
            if (!$doc) {
                throw new \RuntimeException('com_not_found');
            }
            $d = $doc['data'];
            $st = self::dealState($d);
            $spideli = ($d['payment'] ?? '') === 'spideli';
            if (($spideli && $st !== 'paid') || (!$spideli && $st !== 'agreed')) {
                throw new \RuntimeException($spideli && $st === 'awaiting_payment' ? 'com_err_not_paid' : 'com_err_state');
            }
            $cur = (string)($d['currency'] ?? '');
            $net = self::round((float)($d['amount'] ?? 0) - (float)($d['fee']['amount'] ?? 0), $cur);
            $now = Value::serverTimestamp();
            $line = 'wallet/com_' . $dealId . '_s';
            $seller = null;
            $done = false;
            if ($spideli) {
                $seller = $t->get('users/' . (string)($d['sellerId'] ?? ''));
                if (!$seller) {
                    throw new \RuntimeException('com_err_sides');
                }
                $done = (bool)$t->get($line);
            }
            if ($spideli && !$done && $net > 0) {
                $balance = is_numeric($seller['data']['wallet_amount'] ?? null) ? (float)$seller['data']['wallet_amount'] : 0;
                $t->create($line, ['id' => 'com_' . $dealId . '_s', 'user_id' => (string)$d['sellerId'], 'amount' => $net, 'isTopUp' => true,
                    'note' => self::SELLER_NOTE, 'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'customer',
                    'order_id' => (string)$dealId, 'serviceType' => self::FLAG, 'date' => $now]);
                $t->update('users/' . $d['sellerId'], ['wallet_amount' => round($balance + $net, 2)]);
            }
            $t->update(self::DEALS . '/' . $dealId, ['status' => 'settled', 'sellerPaid' => $spideli ? $net : 0, 'settledBy' => (string)$by, 'settledAt' => $now, 'updatedAt' => $now]);
            $t->update(self::ITEMS . '/' . (string)$d['itemId'], ['status' => 'settled', 'settledAt' => $now, 'updatedAt' => $now]);
            return $spideli ? $net : 0.0;
        });
    }

    /** Cancels an open deal: a paid one is refunded in full to the buyer's wallet, once. The item goes back to open. */
    public static function cancelDeal(Firestore $db, $dealId, $why, $by)
    {
        return $db->transaction(function ($t) use ($dealId, $why, $by) {
            $doc = $t->get(self::DEALS . '/' . $dealId);
            if (!$doc || !in_array(self::dealState($doc['data']), self::OPEN_DEAL, true)) {
                throw new \RuntimeException('com_err_state');
            }
            $d = $doc['data'];
            $paid = self::dealState($d) === 'paid';
            $amount = $paid ? (float)($d['amount'] ?? 0) : 0.0;
            $line = 'wallet/refund_com_' . $dealId;
            $buyer = $paid ? $t->get('users/' . (string)($d['buyerId'] ?? '')) : null;
            $done = $paid ? (bool)$t->get($line) : true;
            $item = $t->get(self::ITEMS . '/' . (string)($d['itemId'] ?? ''));
            $now = Value::serverTimestamp();
            if ($paid && !$buyer) {
                throw new \RuntimeException('com_err_sides');
            }
            if ($paid && !$done && $amount > 0) {
                $balance = is_numeric($buyer['data']['wallet_amount'] ?? null) ? (float)$buyer['data']['wallet_amount'] : 0;
                $t->create($line, ['id' => 'refund_com_' . $dealId, 'user_id' => (string)$d['buyerId'], 'amount' => $amount, 'isTopUp' => true,
                    'note' => self::REFUND_NOTE, 'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'customer',
                    'order_id' => (string)$dealId, 'serviceType' => self::FLAG, 'date' => $now]);
                $t->update('users/' . $d['buyerId'], ['wallet_amount' => round($balance + $amount, 2)]);
            }
            $t->update(self::DEALS . '/' . $dealId, ['status' => 'cancelled', 'refunded' => $paid ? $amount : 0, 'cancelReason' => mb_substr((string)$why, 0, 300),
                'cancelledBy' => (string)$by, 'cancelledAt' => $now, 'updatedAt' => $now]);
            if ($item && self::state($item['data']) === 'in_progress') {
                $t->update(self::ITEMS . '/' . (string)$d['itemId'], ['status' => 'open', 'updatedAt' => $now]);
            }
            return $paid ? $amount : 0.0;
        });
    }

    /** Outside Spideli (C10): the operator records that the seller paid Spideli's fee. */
    public static function feeReceived(Firestore $db, $dealId, $by)
    {
        $doc = preg_match(self::ID, (string)$dealId) ? $db->get(self::DEALS . '/' . $dealId) : null;
        if (!$doc || ($doc['data']['payment'] ?? '') !== 'outside' || self::dealState($doc['data']) !== 'settled' || !empty($doc['data']['feeReceived'])) {
            throw new \RuntimeException('com_err_state');
        }
        $db->batch([$db->write('update', self::DEALS . '/' . $dealId, ['feeReceived' => true, 'feeReceivedBy' => (string)$by, 'feeReceivedAt' => Value::serverTimestamp(),
            'updatedAt' => Value::serverTimestamp()])]);
    }

    /* ------------------------------------------------------------------ the expiry job (C8) */

    /** Open items whose validity date has passed become expired (their owners are told). Returns how many. */
    public static function expire(Firestore $db, \DateTimeInterface $now, Notifier $notifier = null)
    {
        $n = 0;
        foreach ($db->query(self::ITEMS, [['status', '==', 'open']], [], 2000) as $r) {
            $until = $r['data']['validUntil'] ?? null;
            if ($until instanceof \DateTimeInterface && $until < $now) {
                $db->batch([$db->write('update', self::ITEMS . '/' . $r['id'], ['status' => 'expired', 'expiredAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp()])]);
                $n++;
                if ($notifier && !empty($r['data']['ownerId'])) {
                    $notifier->send($r['data']['ownerId'], 'com_item_status', ['code' => (string)($r['data']['code'] ?? ''), 'title' => (string)($r['data']['title'] ?? ''),
                        'status' => trans('lang.com_status_expired')], ['itemId' => $r['id']]);
                }
            }
        }
        return $n;
    }

    /* ------------------------------------------------------------------ display */

    public static function amount($v, $currency = '')
    {
        if (!is_numeric($v)) {
            return '';
        }
        $zero = in_array(strtoupper((string)$currency), ['XAF', 'XOF', 'GNF', 'RWF'], true);
        return number_format((float)$v, $zero ? 0 : 2) . ($currency !== '' ? ' ' . strtoupper($currency) : '');
    }

    public static function display($at, $format = 'd M Y, H:i')
    {
        return $at instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone(config('app.timezone')))->format($format) : '';
    }

    public static function badge($status)
    {
        return ['waiting' => 'badge-warning', 'open' => 'badge-success', 'in_progress' => 'badge-info', 'settled' => 'badge-primary', 'cancelled' => 'badge-secondary',
            'expired' => 'badge-light', 'refused' => 'badge-danger', 'awaiting_payment' => 'badge-warning', 'agreed' => 'badge-info', 'paid' => 'badge-success',
            'new' => 'badge-warning', 'chosen' => 'badge-success', 'declined' => 'badge-secondary'][$status] ?? 'badge-light';
    }

    public static function personName(array $u = null)
    {
        return $u ? trim((string)($u['firstName'] ?? '') . ' ' . (string)($u['lastName'] ?? '')) : '';
    }
}
