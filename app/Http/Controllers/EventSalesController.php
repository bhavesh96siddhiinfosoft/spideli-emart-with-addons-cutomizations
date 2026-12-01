<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\EventTickets;
use Illuminate\Http\Request;

/**
 * F5: Event Management > Ticket sales. The app writes one event_orders/{id} per purchase (with its event_tickets/{id},
 * one per ticket, each with its QR code) and adds to the ticket types' `sold` in the same transaction. Read-only here:
 * totals of what customers paid, Spideli's commission and the organizer's share, per currency, added up in PHP
 * (a filtered sum() needs an index the project does not have).
 */
class EventSalesController extends Controller
{
    const PAID = 'paid';

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $error = null;
        $orders = [];
        $events = [];
        $eventId = (string)$request->query('event', '');
        $eventId = preg_match(EventTickets::ID, $eventId) ? $eventId : '';
        $status = in_array($request->query('status'), ['paid', 'refunded', 'canceled'], true) ? $request->query('status') : '';
        try {
            $sections = EventTickets::sections($db);
            $sectionId = EventTickets::currentSection($sections);
            $orders = self::visibleOrders($db, $sectionId, $eventId);
            foreach ($db->query('events', $sectionId !== '' ? [['sectionId', '==', $sectionId]] : [], [], 2000) as $r) {
                $events[$r['id']] = (string)($r['data']['title'] ?? $r['id']);
            }
            asort($events);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }
        if ($status !== '') {
            $orders = array_values(array_filter($orders, function ($o) use ($status) { return ($o['status'] ?? '') === $status; }));
        }
        return view('events.sales', [
            'orders' => array_slice($orders, 0, 1000),
            'totals' => self::totals($orders),
            'names' => self::customerNames($db, $orders),
            'events' => $events,
            'eventId' => $eventId,
            'status' => $status,
            'error' => $error,
        ]);
    }

    /** One ticket sale: the order, its customer, its event and its tickets (with their check-in). */
    public function show($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(EventTickets::ID, (string)$id) ? $db->get('event_orders/' . $id) : null;
        $allowed = Regions::allowedIds();
        if (!$doc || ($allowed && !in_array($doc['data']['regionId'] ?? '', $allowed, true))) {
            return redirect()->route('event-sales')->with('event_error', trans('lang.event_not_found'));
        }
        $order = $doc['data'] + ['id' => $doc['id']];
        $error = null;
        $event = null;
        $customer = null;
        $tickets = [];
        try {
            $event = preg_match(EventTickets::ID, (string)($order['eventId'] ?? '')) ? $db->get('events/' . $order['eventId']) : null;
            $customer = preg_match(EventTickets::ID, (string)($order['userId'] ?? '')) ? $db->get('users/' . $order['userId']) : null;
            foreach ($db->query('event_tickets', [['orderId', '==', $order['id']]], [], 200) as $r) {
                $tickets[] = $r['data'] + ['id' => $r['id']];
            }
            usort($tickets, function ($a, $b) { return strnatcmp($a['id'], $b['id']); });
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }
        $regionName = '';
        try {
            $regionName = (new Regions($db))->name((string)($order['regionId'] ?? ''));
        } catch (\Throwable $e) {
            report($e);
        }
        return view('events.sale', [
            'order' => $order,
            'event' => $event ? $event['data'] + ['id' => $event['id']] : [],
            'customer' => $customer['data'] ?? [],
            'tickets' => $tickets,
            'regionName' => $regionName,
            'error' => $error,
        ]);
    }

    /** The orders of the section (or of one event), in this admin's regions, newest first. */
    public static function visibleOrders(Firestore $db, $sectionId, $eventId)
    {
        $where = $eventId !== '' ? [['eventId', '==', $eventId]] : ($sectionId !== '' ? [['sectionId', '==', $sectionId]] : []);
        $allowed = Regions::allowedIds();
        $out = [];
        foreach ($db->query('event_orders', $where, [], 3000) as $r) {
            if ($allowed && !in_array($r['data']['regionId'] ?? '', $allowed, true)) {
                continue;
            }
            $out[] = $r['data'] + ['id' => $r['id']];
        }
        usort($out, [self::class, 'newestFirst']);
        return $out;
    }

    public static function newestFirst($a, $b)
    {
        $x = $a['createdAt'] ?? null;
        $y = $b['createdAt'] ?? null;
        return ($y instanceof \DateTimeInterface ? $y->getTimestamp() : 0) <=> ($x instanceof \DateTimeInterface ? $x->getTimestamp() : 0);
    }

    /** Paid orders only: currency => [orders, tickets, total, commission, organizer]. */
    public static function totals(array $orders)
    {
        $t = [];
        foreach ($orders as $o) {
            if (($o['status'] ?? '') !== self::PAID) {
                continue;
            }
            $cur = (string)($o['currency'] ?? '');
            $t[$cur] = $t[$cur] ?? ['orders' => 0, 'tickets' => 0, 'total' => 0, 'commission' => 0, 'organizer' => 0];
            $t[$cur]['orders']++;
            $t[$cur]['tickets'] += (int)($o['quantity'] ?? 0);
            $t[$cur]['total'] += is_numeric($o['total'] ?? null) ? $o['total'] : 0;
            $t[$cur]['commission'] += is_numeric($o['commission'] ?? null) ? $o['commission'] : 0;
            $t[$cur]['organizer'] += is_numeric($o['organizerAmount'] ?? null) ? $o['organizerAmount'] : 0;
        }
        ksort($t);
        return $t;
    }

    /** userId => "First Last" (the order's own customerName first). */
    public static function customerNames(Firestore $db, array $orders)
    {
        $out = [];
        $missing = [];
        foreach ($orders as $o) {
            $uid = (string)($o['userId'] ?? '');
            if (trim((string)($o['customerName'] ?? '')) !== '') {
                $out[$uid] = trim($o['customerName']);
            } elseif (preg_match(EventTickets::ID, $uid)) {
                $missing[$uid] = 'users/' . $uid;
            }
        }
        $missing = array_diff_key($missing, $out);
        if ($missing) {
            try {
                foreach ($db->getMany(array_slice(array_values($missing), 0, 300)) as $doc) {
                    if ($doc) {
                        $out[$doc['id']] = trim(($doc['data']['firstName'] ?? '') . ' ' . ($doc['data']['lastName'] ?? ''));
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return $out;
    }

    /** "2 x VIP, 1 x Classic" */
    public static function itemsText(array $order)
    {
        $parts = [];
        foreach ((array)($order['items'] ?? []) as $i) {
            if (is_array($i)) {
                $parts[] = (int)($i['quantity'] ?? 0) . ' x ' . ($i['name'] ?? '');
            }
        }
        return implode(', ', $parts);
    }
}
