<?php

namespace App\Helpers;

use App\Finance\Firestore;
use App\Finance\Value;

/**
 * Spideli Carpool OF3 c (second client document; user 9 Dec, D17–D21; plan docs/CARPOOL-POOLMATE-INTEGRATION-PLAN.txt
 * section 9): routes between delivery companies. A company is an Owner (users role driver + isOwner, approved =
 * isDocumentVerify). In the driver app, company B publishes a route with its price per kg; company A hands one of its
 * existing parcel orders to that route. The apps only change statuses; this server moves the money (as carpool D8):
 *
 *   company_routes/{id}     ownerId, regionId, from, to, stopOvers, departureAt, capacityKg, pricePerKg, status
 *                           published | cancelled | completed (app); bookedKg (server only)
 *   company_handovers/{id}  orderId, routeId, fromOwnerId (A), toOwnerId (B), weightKg, status requested -> B: accepted /
 *                           refused; A: cancelled; B's driver: collected (QR scanned); delivered (server / admin) (app);
 *                           price, commission, total, currency, paymentStatus unpaid | paid | refunded | settled,
 *                           payFailReason, refundReason, ownerEarning (server only)
 *   regions/{id}.companyRoutes  {enabled, commissionType percentage | fixed (per handover), commission}
 *
 * The job (company:handovers, every 10 minutes): accepted + unpaid -> A's wallet debited and held (or payment_failed /
 * refused when there is no room); requested at departure -> refused; paid + cancelled / route cancelled / order cancelled
 * -> refunded to A; paid + the order completed (or marked delivered by the admin) -> paid to B minus the commission.
 */
class CompanyRoutes
{
    const ID = '/^[A-Za-z0-9_-]{1,128}$/';
    const ROUTE_STATUSES = ['published', 'cancelled', 'completed'];
    const STATUSES = ['requested', 'accepted', 'refused', 'cancelled', 'collected', 'delivered', 'payment_failed'];
    const PAYMENT_STATUSES = ['unpaid', 'paid', 'refunded', 'settled'];
    const ZERO_DECIMAL = ['XAF', 'XOF', 'GNF', 'RWF'];
    const DELIVERED_ORDER = ['Order Completed'];
    const CANCELLED_ORDER = ['Order Cancelled'];
    const FLAG = 'company-routes';

    public static function defaultSettings()
    {
        return ['enabled' => false, 'commissionType' => 'percentage', 'commission' => 10];
    }

    /** A region's company route settings (regions/{id}.companyRoutes), the defaults for what is not saved. */
    public static function settings(array $region = null)
    {
        $s = is_array($region['companyRoutes'] ?? null) ? $region['companyRoutes'] : [];
        $d = self::defaultSettings();
        return [
            'enabled' => ($s['enabled'] ?? false) === true,
            'commissionType' => in_array($s['commissionType'] ?? '', ['percentage', 'fixed'], true) ? $s['commissionType'] : $d['commissionType'],
            'commission' => is_numeric($s['commission'] ?? null) && $s['commission'] >= 0 ? $s['commission'] + 0 : $d['commission'],
        ];
    }

    public static function decimals($currency)
    {
        return in_array(strtoupper((string)$currency), self::ZERO_DECIMAL, true) ? 0 : 2;
    }

    /** The order counts as delivered: the parcel service's own completion (D20). */
    public static function orderDelivered(array $order = null)
    {
        return $order && (in_array($order['status'] ?? '', self::DELIVERED_ORDER, true) || ($order['parcelStatus'] ?? '') === 'Delivered');
    }

    public static function orderCancelled(array $order = null)
    {
        return $order && (in_array($order['status'] ?? '', self::CANCELLED_ORDER, true) || ($order['parcelStatus'] ?? '') === 'Cancelled');
    }

    /**
     * What to do with a handover now: ['action' => charge|refund|settle|expire|none, 'why' => code, 'status' => new status
     * or null]. Pure: the job and its dry run use it.
     */
    public static function decide(array $h, ?array $route, ?array $order, \DateTimeInterface $now)
    {
        $none = ['action' => 'none', 'why' => '', 'status' => null];
        $st = (string)($h['status'] ?? '');
        $pay = (string)($h['paymentStatus'] ?? 'unpaid');
        $rs = (string)($route['status'] ?? '');
        $dep = ($route['departureAt'] ?? null) instanceof \DateTimeInterface ? $route['departureAt'] : null;
        if ($pay === 'unpaid' || $pay === '') {
            if (!$route || !$order) {
                return in_array($st, ['requested', 'accepted'], true) ? ['action' => 'expire', 'why' => 'gone', 'status' => 'refused'] : $none;
            }
            if (in_array($st, ['requested', 'accepted'], true) && ($rs === 'cancelled' || self::orderCancelled($order))) {
                return ['action' => 'expire', 'why' => $rs === 'cancelled' ? 'route_cancelled' : 'order_cancelled', 'status' => 'refused'];
            }
            if ($st === 'accepted') {
                return ['action' => 'charge', 'why' => 'accepted', 'status' => null];
            }
            if ($st === 'requested' && $dep && $dep->getTimestamp() <= $now->getTimestamp()) {
                return ['action' => 'expire', 'why' => 'no_answer', 'status' => 'refused'];
            }
            return $none;
        }
        if ($pay !== 'paid') {
            return $none;
        }
        if ($st === 'delivered' || (in_array($st, ['accepted', 'collected'], true) && self::orderDelivered($order))) {
            return ['action' => 'settle', 'why' => $st === 'delivered' ? 'admin' : 'order_completed', 'status' => 'delivered'];
        }
        if ($st === 'cancelled') {
            return ['action' => 'refund', 'why' => 'cancelled', 'status' => null];
        }
        if (in_array($st, ['accepted', 'collected'], true) && (!$route || $rs === 'cancelled')) {
            return ['action' => 'refund', 'why' => 'route_cancelled', 'status' => 'cancelled'];
        }
        if (in_array($st, ['accepted', 'collected'], true) && (!$order || self::orderCancelled($order))) {
            return ['action' => 'refund', 'why' => 'order_cancelled', 'status' => 'cancelled'];
        }
        return $none;
    }

    /** The handovers that need something now: [id => ['handover', 'route', 'order', 'plan']]. */
    public static function due(Firestore $db, \DateTimeInterface $now)
    {
        $rows = [];
        foreach ($db->query('company_handovers', [], [], 5000) as $r) {
            $st = (string)($r['data']['status'] ?? '');
            $pay = (string)($r['data']['paymentStatus'] ?? 'unpaid');
            if (in_array($pay, ['refunded', 'settled'], true) || (in_array($st, ['refused', 'payment_failed', 'cancelled'], true) && $pay !== 'paid')) {
                continue;
            }
            $rows[$r['id']] = $r['data'];
        }
        $routes = self::many($db, 'company_routes', array_column($rows, 'routeId'));
        $orders = self::many($db, 'parcel_orders', array_column($rows, 'orderId'));
        $out = [];
        foreach ($rows as $id => $h) {
            $plan = self::decide($h, $routes[$h['routeId'] ?? ''] ?? null, $orders[$h['orderId'] ?? ''] ?? null, $now);
            if ($plan['action'] !== 'none') {
                $out[$id] = ['handover' => $h, 'route' => $routes[$h['routeId'] ?? ''] ?? null, 'order' => $orders[$h['orderId'] ?? ''] ?? null, 'plan' => $plan];
            }
        }
        return $out;
    }

    /** [id => data] of documents of one collection. */
    public static function many(Firestore $db, $collection, array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids), function ($x) { return preg_match(self::ID, $x); })));
        $out = [];
        foreach (array_chunk($ids, 100) as $chunk) {
            foreach ($db->getMany(array_map(function ($x) use ($collection) { return $collection . '/' . $x; }, $chunk)) as $path => $doc) {
                if ($doc) {
                    $out[substr($path, strlen($collection) + 1)] = $doc['data'];
                }
            }
        }
        return $out;
    }

    /** [currency code, region settings] of a region. */
    public static function regionInfo(Firestore $db, $regionId)
    {
        $region = preg_match(self::ID, (string)$regionId) ? $db->get('regions/' . $regionId) : null;
        $cur = $region && preg_match(self::ID, (string)($region['data']['currencyId'] ?? '')) ? $db->get('currencies/' . $region['data']['currencyId']) : null;
        return [strtoupper((string)($cur['data']['code'] ?? '')), self::settings($region['data'] ?? null)];
    }

    /** The commission on a handover's price: percentage, or fixed per handover; never above the price (D18). */
    public static function commissionOn(array $settings, $price, $currency)
    {
        $amount = $settings['commissionType'] === 'percentage' ? $price * $settings['commission'] / 100 : $settings['commission'];
        return round(min(max(0, $amount), max(0, $price)), self::decimals($currency));
    }

    /**
     * Does what decide() says for one handover, in ONE transaction on fresh data (reads first: the handover, its route, its
     * order, the wallet owner and the fixed wallet line). Returns the action done (charge | payment_failed | no_room |
     * refund | settle | expire | none).
     */
    public static function process(Firestore $db, $id, \DateTimeInterface $now)
    {
        if (!preg_match(self::ID, (string)$id)) {
            return 'none';
        }
        $info = [];
        return $db->transaction(function ($t) use ($db, $id, $now, &$info) {
            $doc = $t->get('company_handovers/' . $id);
            $h = $doc['data'] ?? null;
            if (!$h) {
                return 'none';
            }
            $routeId = (string)($h['routeId'] ?? '');
            $orderId = (string)($h['orderId'] ?? '');
            $route = preg_match(self::ID, $routeId) ? $t->get('company_routes/' . $routeId) : null;
            $order = preg_match(self::ID, $orderId) ? $t->get('parcel_orders/' . $orderId) : null;
            $plan = self::decide($h, $route['data'] ?? null, $order['data'] ?? null, $now);
            if ($plan['action'] === 'none') {
                return 'none';
            }
            $v = Value::serverTimestamp();
            $upd = ['updatedAt' => $v];
            $rid = (string)($route['data']['regionId'] ?? ($h['regionId'] ?? ''));
            $info[$rid] = $info[$rid] ?? self::regionInfo($db, $rid);
            [$cur, $settings] = $info[$rid];
            $cur = (string)($h['currency'] ?? '') !== '' ? (string)$h['currency'] : $cur;
            $d = self::decimals($cur);
            $total = is_numeric($h['total'] ?? null) ? round((float)$h['total'], $d) : 0;
            $weight = is_numeric($h['weightKg'] ?? null) ? round((float)$h['weightKg'], 2) : 0.0;

            if ($plan['action'] === 'expire') {
                $t->update('company_handovers/' . $id, $upd + ['status' => $plan['status'], 'refusedBy' => 'system', 'refuseReason' => $plan['why'], 'refusedAt' => $v]);
                return 'expire';
            }

            if ($plan['action'] === 'charge') {
                $from = (string)($h['fromOwnerId'] ?? '');
                $a = preg_match(self::ID, $from) ? $t->get('users/' . $from) : null;
                $linePath = 'wallet/company_handover_' . $id . '_c';
                $line = $t->get($linePath);
                $r = $route['data'];
                $free = max(0.0, (float)($r['capacityKg'] ?? 0) - (float)($r['bookedKg'] ?? 0));
                $perKg = is_numeric($r['pricePerKg'] ?? null) ? (float)$r['pricePerKg'] : -1;
                if (!$settings['enabled'] || $cur === '' || $perKg < 0 || $weight <= 0 || $weight > $free + 0.0001
                    || ($r['status'] ?? '') !== 'published' || !$a || ($a['data']['isOwner'] ?? false) !== true) {
                    $t->update('company_handovers/' . $id, $upd + ['status' => 'refused', 'refusedBy' => 'system', 'refusedAt' => $v,
                        'refuseReason' => !$settings['enabled'] ? 'not_enabled' : ($weight > $free + 0.0001 ? 'no_room' : 'invalid')]);
                    return 'no_room';
                }
                $price = round($perKg * $weight, $d);
                $commission = self::commissionOn($settings, $price, $cur);
                $bal = is_numeric($a['data']['wallet_amount'] ?? null) ? (float)$a['data']['wallet_amount'] : 0.0;
                if ($bal + 0.0001 < $price) {
                    $t->update('company_handovers/' . $id, $upd + ['status' => 'payment_failed', 'payFailReason' => 'low_balance', 'price' => $price, 'currency' => $cur]);
                    return 'payment_failed';
                }
                if (!$line) {
                    $t->create($linePath, ['id' => 'company_handover_' . $id . '_c', 'user_id' => $from, 'amount' => $price, 'isTopUp' => false,
                        'note' => 'Company route handover', 'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'driver',
                        'order_id' => $orderId, 'serviceType' => self::FLAG, 'date' => $v]);
                    $t->update('users/' . $from, ['wallet_amount' => round($bal - $price, $d)]);
                }
                $t->update('company_routes/' . $routeId, ['bookedKg' => round((float)($r['bookedKg'] ?? 0) + $weight, 2), 'updatedAt' => $v]);
                $t->update('parcel_orders/' . $orderId, ['companyHandoverId' => $id, 'handedOverToOwnerId' => (string)($h['toOwnerId'] ?? '')]);
                $t->update('company_handovers/' . $id, $upd + ['paymentStatus' => 'paid', 'price' => $price, 'total' => $price, 'commission' => $commission,
                    'commissionRate' => ['type' => $settings['commissionType'], 'commission' => $settings['commission']], 'pricePerKg' => $perKg,
                    'currency' => $cur, 'paidAt' => $v]);
                return 'charge';
            }

            if ($plan['action'] === 'refund') {
                $from = (string)($h['fromOwnerId'] ?? '');
                $a = preg_match(self::ID, $from) ? $t->get('users/' . $from) : null;
                $linePath = 'wallet/refund_company_handover_' . $id;
                $line = $t->get($linePath);
                if (!$a) {
                    throw new \RuntimeException('sending company not found');
                }
                if ($total > 0 && !$line) {
                    $bal = is_numeric($a['data']['wallet_amount'] ?? null) ? (float)$a['data']['wallet_amount'] : 0.0;
                    $t->create($linePath, ['id' => 'refund_company_handover_' . $id, 'user_id' => $from, 'amount' => $total, 'isTopUp' => true,
                        'note' => 'Company route handover refunded', 'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'driver',
                        'order_id' => $orderId, 'serviceType' => self::FLAG, 'date' => $v]);
                    $t->update('users/' . $from, ['wallet_amount' => round($bal + $total, $d)]);
                }
                if ($route && empty($h['spaceReleased'])) {
                    $t->update('company_routes/' . $routeId, ['bookedKg' => max(0, round((float)($route['data']['bookedKg'] ?? 0) - $weight, 2)), 'updatedAt' => $v]);
                    $upd['spaceReleased'] = true;
                }
                if ($order && ($order['data']['companyHandoverId'] ?? '') === $id) {
                    $t->update('parcel_orders/' . $orderId, ['companyHandoverId' => null, 'handedOverToOwnerId' => null]);
                }
                $upd += ['paymentStatus' => 'refunded', 'refundedAt' => $v, 'refundReason' => $plan['why']];
                if ($plan['status'] !== null) {
                    $upd += ['status' => $plan['status'], 'cancelledBy' => 'system', 'cancelledAt' => $v];
                }
                $t->update('company_handovers/' . $id, $upd);
                return 'refund';
            }

            // settle: company B is paid, minus the commission (D19)
            $to = (string)($h['toOwnerId'] ?? '');
            $b = preg_match(self::ID, $to) ? $t->get('users/' . $to) : null;
            $linePath = 'wallet/earning_company_handover_' . $id;
            $line = $t->get($linePath);
            if (!$b) {
                throw new \RuntimeException('carrying company not found');
            }
            $commission = is_numeric($h['commission'] ?? null) ? round((float)$h['commission'], $d) : 0;
            $earning = max(0, round($total - $commission, $d));
            if ($earning > 0 && !$line) {
                $bal = is_numeric($b['data']['wallet_amount'] ?? null) ? (float)$b['data']['wallet_amount'] : 0.0;
                $t->create($linePath, ['id' => 'earning_company_handover_' . $id, 'user_id' => $to, 'amount' => $earning, 'isTopUp' => true,
                    'note' => 'Company route earning', 'payment_method' => 'Wallet', 'payment_status' => 'success', 'transactionUser' => 'driver',
                    'order_id' => $orderId, 'serviceType' => self::FLAG, 'date' => $v]);
                $t->update('users/' . $to, ['wallet_amount' => round($bal + $earning, $d)]);
            }
            $t->update('company_handovers/' . $id, $upd + ['status' => 'delivered', 'paymentStatus' => 'settled', 'settledAt' => $v, 'ownerEarning' => $earning,
                'settleReason' => $plan['why'], 'deliveredAt' => $h['deliveredAt'] ?? $v]);
            return 'settle';
        });
    }

    /** Admin: cancel a paid handover that is not delivered; the next run refunds company A. */
    public static function cancel(Firestore $db, $id, $reason, $by)
    {
        return $db->transaction(function ($t) use ($id, $reason, $by) {
            $doc = $t->get('company_handovers/' . $id);
            $h = $doc['data'] ?? null;
            if (!$h || in_array($h['status'] ?? '', ['delivered', 'cancelled', 'refused', 'payment_failed'], true) || in_array($h['paymentStatus'] ?? '', ['settled', 'refunded'], true)) {
                return false;
            }
            $v = Value::serverTimestamp();
            $t->update('company_handovers/' . $id, ['status' => 'cancelled', 'cancelledBy' => 'admin', 'cancelledByAdmin' => (string)$by,
                'cancelReason' => mb_substr((string)$reason, 0, 300), 'cancelledAt' => $v, 'updatedAt' => $v]);
            return true;
        });
    }

    /** Admin: mark a paid handover delivered (the order was delivered outside the app); the next run pays company B. */
    public static function markDelivered(Firestore $db, $id, $by)
    {
        return $db->transaction(function ($t) use ($id, $by) {
            $doc = $t->get('company_handovers/' . $id);
            $h = $doc['data'] ?? null;
            if (!$h || !in_array($h['status'] ?? '', ['accepted', 'collected'], true) || ($h['paymentStatus'] ?? '') !== 'paid') {
                return false;
            }
            $v = Value::serverTimestamp();
            $t->update('company_handovers/' . $id, ['status' => 'delivered', 'deliveredBy' => 'admin', 'deliveredByAdmin' => (string)$by, 'deliveredAt' => $v, 'updatedAt' => $v]);
            return true;
        });
    }

    /** A company's display name (Owner): its company name, else first + last name. */
    public static function companyName(array $u = null)
    {
        if (!$u) {
            return '';
        }
        foreach (['companyName', 'company_name', 'businessName'] as $k) {
            if (trim((string)($u[$k] ?? '')) !== '') {
                return trim((string)$u[$k]);
            }
        }
        return trim(($u['firstName'] ?? '') . ' ' . ($u['lastName'] ?? '')) ?: (string)($u['email'] ?? '');
    }

    public static function place($p)
    {
        return is_array($p) ? trim((string)($p['name'] ?? ($p['address'] ?? ''))) : (string)$p;
    }

    public static function amount($v, $currency = '')
    {
        if (!is_numeric($v)) {
            return '';
        }
        $v = (float)$v;
        return trim((floor($v) == $v ? number_format($v, 0, '.', ',') : number_format($v, 2, '.', ',')) . ' ' . $currency);
    }

    public static function display($at)
    {
        return $at instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone(config('app.timezone')))->format('d M Y, H:i') : '';
    }

    public static function badge($s)
    {
        return ['published' => 'badge-primary', 'completed' => 'badge-success', 'cancelled' => 'badge-secondary', 'requested' => 'badge-warning',
            'accepted' => 'badge-info', 'collected' => 'badge-info', 'delivered' => 'badge-success', 'refused' => 'badge-danger', 'payment_failed' => 'badge-danger',
            'unpaid' => 'badge-light', 'paid' => 'badge-info', 'refunded' => 'badge-secondary', 'settled' => 'badge-success'][$s] ?? 'badge-secondary';
    }
}
