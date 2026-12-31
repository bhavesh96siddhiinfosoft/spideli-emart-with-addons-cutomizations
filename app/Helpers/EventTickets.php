<?php

namespace App\Helpers;

/**
 * F5: Event Management (event tickets sold by Spideli). Rules shared by the admin's event screens.
 *
 * Collections (the admin writes the first three, the app writes the orders and tickets):
 *   event_categories/{id}  event_organizers/{id}  events/{id}  event_orders/{id}  event_tickets/{id}
 *
 * An event's ticket types are a map in the event document, events/{id}.ticketTypes.{typeId}
 * {id, name, price, quantity, sold, order, isActive}: the app adds to `sold` in the same transaction as the order, so a
 * type closes by itself when sold reaches quantity.
 */
class EventTickets
{
    const FLAG = 'event-service';
    const ID = '/^[A-Za-z0-9_-]{1,64}$/';
    const STATUSES = ['active', 'postponed', 'canceled'];
    /** "Almost sold out" when no more than this share of the tickets is left. */
    const ALMOST_SOLD_OUT = 0.10;

    /**
     * What the customer sees: canceled, postponed, ended, sold_out, almost_sold_out or available.
     */
    public static function availability(array $event, \DateTimeInterface $now = null)
    {
        $status = $event['status'] ?? 'active';
        if ($status === 'canceled' || $status === 'postponed') {
            return $status;
        }
        $now = $now ?: new \DateTimeImmutable('now');
        $end = $event['endAt'] ?? ($event['startAt'] ?? null);
        if ($end instanceof \DateTimeInterface && $end < $now) {
            return 'ended';
        }
        [$total, $left] = self::counts($event);
        if ($total <= 0 || $left <= 0) {
            return 'sold_out';
        }
        if ($left <= max(1, (int)ceil($total * self::ALMOST_SOLD_OUT))) {
            return 'almost_sold_out';
        }
        return 'available';
    }

    /** [tickets on sale, tickets left] over the active ticket types. */
    public static function counts(array $event)
    {
        $total = 0;
        $left = 0;
        foreach (self::types($event) as $t) {
            if (!$t['isActive']) {
                continue;
            }
            $total += $t['quantity'];
            $left += max(0, $t['quantity'] - $t['sold']);
        }
        return [$total, $left];
    }

    /** The ticket types, cleaned and sorted by their order. */
    public static function types(array $event)
    {
        $out = [];
        foreach ((array)($event['ticketTypes'] ?? []) as $id => $t) {
            if (!is_array($t)) {
                continue;
            }
            $out[] = [
                'id' => (string)($t['id'] ?? $id),
                'name' => (string)($t['name'] ?? ''),
                'price' => is_numeric($t['price'] ?? null) ? $t['price'] + 0 : 0,
                'quantity' => (int)($t['quantity'] ?? 0),
                'sold' => (int)($t['sold'] ?? 0),
                'order' => (int)($t['order'] ?? 0),
                'isActive' => ($t['isActive'] ?? true) !== false,
            ];
        }
        usort($out, function ($a, $b) {
            return $a['order'] <=> $b['order'] ?: strcmp($a['name'], $b['name']);
        });
        return $out;
    }

    /** The lowest price of a type still on sale (else of any active type); null with none. */
    public static function fromPrice(array $ticketTypes)
    {
        $onSale = [];
        $active = [];
        foreach (self::types(['ticketTypes' => $ticketTypes]) as $t) {
            if ($t['isActive']) {
                $active[] = $t['price'];
                if ($t['sold'] < $t['quantity']) {
                    $onSale[] = $t['price'];
                }
            }
        }
        $prices = $onSale ?: $active;
        return $prices ? min($prices) : null;
    }

    /**
     * Spideli's commission on each ticket: the event's own when it has one, else the Event section's admin commission
     * (sections/{id}.adminCommision {enable, type: percentage|fixed, commission}). ['type','value','source'].
     */
    public static function commission(array $event, array $section = null)
    {
        $c = $event['commission'] ?? null;
        if (is_array($c) && in_array($c['type'] ?? '', ['percentage', 'fixed'], true)) {
            return ['type' => $c['type'], 'value' => (float)($c['value'] ?? 0), 'source' => 'event'];
        }
        $section = SectionRegion::forRegion($section, (string)($event['regionId'] ?? ''));   // F113: the event's region's amount
        $s = $section['adminCommision'] ?? null;
        if (is_array($s) && !empty($s['enable']) && in_array($s['type'] ?? '', ['percentage', 'fixed'], true)) {
            return ['type' => $s['type'], 'value' => (float)($s['commission'] ?? 0), 'source' => 'section'];
        }
        return ['type' => 'percentage', 'value' => 0.0, 'source' => 'none'];
    }

    /** The commission taken on one ticket of this price (a fixed commission never more than the price). */
    public static function commissionOn($price, array $commission)
    {
        $price = (float)$price;
        if ($commission['type'] === 'fixed') {
            return min($price, max(0, (float)$commission['value']));
        }
        return round($price * max(0, min(100, (float)$commission['value'])) / 100, 2);
    }

    /** The region's time zone from its country code (CM -> Africa/Douala); the panel's when unknown. */
    public static function timezoneFor($countryCode)
    {
        $code = strtoupper(trim((string)$countryCode));
        if (preg_match('/^[A-Z]{2}$/', $code)) {
            $zones = \DateTimeZone::listIdentifiers(\DateTimeZone::PER_COUNTRY, $code);
            if ($zones) {
                return $zones[0];
            }
        }
        return config('app.timezone');
    }

    /** The section ids whose service is the Event Service. [id => name] */
    public static function sections($db)
    {
        $out = [];
        foreach ($db->query('sections', [['serviceTypeFlag', '==', self::FLAG]]) as $r) {
            $out[$r['id']] = (string)($r['data']['name'] ?? $r['id']);
        }
        asort($out);
        return $out;
    }

    /** The Event section chosen in the header, when it is one. */
    public static function currentSection(array $sections)
    {
        $id = (string)($_COOKIE['section_id'] ?? '');
        return ($_COOKIE['service_type'] ?? '') === self::FLAG && isset($sections[$id]) ? $id : '';
    }

    /** "2026-12-24T20:00" in $tz for an <input type="datetime-local">. */
    public static function localInput($at, $tz)
    {
        if (!$at instanceof \DateTimeInterface) {
            return '';
        }
        return \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone($tz))->format('Y-m-d\TH:i');
    }

    public static function display($at, $tz = null)
    {
        if (!$at instanceof \DateTimeInterface) {
            return '';
        }
        return \DateTimeImmutable::createFromInterface($at)->setTimezone(new \DateTimeZone($tz ?: config('app.timezone')))->format('d M Y, H:i');
    }

    /** A number for display: no decimals for whole amounts. */
    public static function amount($v, $currency = '')
    {
        $v = (float)$v;
        $s = floor($v) == $v ? number_format($v, 0, '.', ',') : number_format($v, 2, '.', ',');
        return trim($s . ' ' . $currency);
    }
}
