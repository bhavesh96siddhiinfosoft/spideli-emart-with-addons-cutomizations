<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\EventTickets;
use Illuminate\Http\Request;

/**
 * F5 (decision 30 Nov): Event Management > Check-in, the door check. The QR code of a ticket holds
 * "SPDEVT:{ticketId}:{code}" (event_tickets/{ticketId}.code). A valid ticket is marked used, in a transaction, so the
 * same ticket can never let two people in. A camera, a USB scanner (it types the code and Enter) or typing works.
 */
class EventCheckinController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $eventId = (string)$request->query('event', session('event_checkin_event', ''));
        $eventId = preg_match(EventTickets::ID, $eventId) ? $eventId : '';
        $events = [];
        $recent = [];
        $error = null;
        try {
            $sections = EventTickets::sections($db);
            $section = EventTickets::currentSection($sections);
            $allowed = Regions::allowedIds();
            foreach ($db->query('events', $section !== '' ? [['sectionId', '==', $section]] : [], [], 2000) as $r) {
                if (($r['data']['status'] ?? '') === 'canceled' || ($allowed && !in_array($r['data']['regionId'] ?? '', $allowed, true))) {
                    continue;
                }
                $events[$r['id']] = (string)($r['data']['title'] ?? $r['id']);
            }
            asort($events);
            if ($eventId !== '' && isset($events[$eventId])) {
                foreach ($db->query('event_tickets', [['eventId', '==', $eventId]], [], 5000) as $r) {
                    if (($r['data']['status'] ?? '') === 'used') {
                        $recent[] = $r['data'] + ['id' => $r['id']];
                    }
                }
                usort($recent, function ($a, $b) {
                    $x = $a['usedAt'] ?? null; $y = $b['usedAt'] ?? null;
                    return ($y instanceof \DateTimeInterface ? $y->getTimestamp() : 0) <=> ($x instanceof \DateTimeInterface ? $x->getTimestamp() : 0);
                });
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }
        return view('events.checkin', [
            'events' => $events,
            'eventId' => isset($events[$eventId]) ? $eventId : '',
            'recentCount' => count($recent),
            'recent' => array_slice($recent, 0, 20),
            'result' => session('event_checkin'),
            'error' => $error,
        ]);
    }

    public function check(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:200', 'event' => 'nullable|string|max:64']);
        $eventId = preg_match(EventTickets::ID, (string)($data['event'] ?? '')) ? (string)$data['event'] : '';
        $request->session()->put('event_checkin_event', $eventId);
        $result = $this->checkCode(app(Firestore::class), trim($data['code']), $eventId);
        return redirect()->route('event-checkin', $eventId !== '' ? ['event' => $eventId] : [])->with('event_checkin', $result);
    }

    /** ['state' => admitted|used|refunded|canceled|wrong_event|event_canceled|unknown, + ticket details]. */
    public function checkCode(Firestore $db, $code, $eventId = '')
    {
        // the QR code ("SPDEVT:{ticketId}:{code}"), or the ticket's code typed from the ticket ("7KQ2M9XHPA")
        $code = trim((string)$code);
        if (preg_match('/^SPDEVT:([A-Za-z0-9_-]{1,64}):([A-Za-z0-9]{4,32})$/', $code, $m)) {
            [, $ticketId, $secret] = $m;
        } elseif (preg_match('/^[A-Za-z0-9]{6,32}$/', $code)) {
            $secret = strtoupper($code);
            $found = $db->query('event_tickets', [['code', '==', $secret]], [], 2);
            if (count($found) !== 1) {   // none, or (very unlikely) two tickets with that code: the QR is needed
                return ['state' => 'unknown'];
            }
            $ticketId = $found[0]['id'];
        } else {
            return ['state' => 'unknown'];
        }
        $admin = auth()->user();
        $by = $admin ? trim(($admin->name ?? '') . ' (#' . $admin->id . ')') : '';
        $allowed = Regions::allowedIds();
        return $db->transaction(function ($t) use ($ticketId, $secret, $eventId, $by, $allowed) {
            $ticket = $t->get('event_tickets/' . $ticketId);
            if (!$ticket || !hash_equals((string)($ticket['data']['code'] ?? ''), $secret)) {
                return ['state' => 'unknown'];
            }
            $d = $ticket['data'];
            $event = $t->get('events/' . ($d['eventId'] ?? '_'));
            $e = $event['data'] ?? [];
            if ($allowed && !in_array($e['regionId'] ?? '', $allowed, true)) {
                return ['state' => 'unknown'];
            }
            $info = ['ticketId' => $ticketId, 'type' => (string)($d['ticketTypeName'] ?? ''), 'event' => (string)($e['title'] ?? ($d['eventId'] ?? '')),
                'holder' => (string)($d['holderName'] ?? ''), 'usedAt' => $d['usedAt'] ?? null, 'timezone' => $e['timezone'] ?? null];
            if ($eventId !== '' && ($d['eventId'] ?? '') !== $eventId) {
                return ['state' => 'wrong_event'] + $info;
            }
            if (($e['status'] ?? '') === 'canceled') {
                return ['state' => 'event_canceled'] + $info;
            }
            $status = (string)($d['status'] ?? '');
            if ($status !== 'valid') {
                return ['state' => in_array($status, ['used', 'refunded', 'canceled'], true) ? $status : 'unknown'] + $info;
            }
            $t->update('event_tickets/' . $ticketId, ['status' => 'used', 'usedAt' => Value::serverTimestamp(), 'usedBy' => $by]);
            return ['state' => 'admitted'] + $info;
        });
    }
}
