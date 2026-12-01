<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\EventRefunds;
use App\Helpers\EventTickets;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * F5: Event Management > Events. events/{id}: the event page of the app (image, name, date, venue, "from" price,
 * status, ticket types, description and program, venue and access, practical information and conditions, organizer,
 * PDF documents). Ticket types live in the event (ticketTypes.{typeId}) with their quota and the number sold, which
 * only the app's purchase transaction increases; saving here keeps what was sold (read in the same transaction).
 * Each event belongs to an Event section (the app's service) and to one region, whose currency its prices are in.
 */
class EventController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** The dashboard of an Event section (HomeController sends event-service here). */
    public function dashboard($sectionId = null)
    {
        $db = app(Firestore::class);
        $request = request();
        $error = null;
        $events = [];
        $orders = [];
        $sections = [];
        $organizers = [];
        $section = null;
        try {
            $sections = EventTickets::sections($db);
            $sectionId = isset($sections[$sectionId]) ? $sectionId : EventTickets::currentSection($sections);
            $section = $sectionId !== '' ? $db->get('sections/' . $sectionId) : null;
            $events = $this->visibleEvents($db, $sectionId);
            $orders = EventSalesController::visibleOrders($db, $sectionId, '');
            foreach ($db->query('event_organizers') as $r) {
                $organizers[$r['id']] = $r['data'] + ['id' => $r['id']];
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }

        // the period of the "Filter by" bar, as on the other dashboards: all, a year, a month or two dates
        $tz = new \DateTimeZone(config('app.timezone'));
        $now = new \DateTimeImmutable('now', $tz);
        $view = in_array($request->query('view'), ['year', 'month', 'custom'], true) ? $request->query('view') : '';
        $year = (int)$request->query('year', $now->format('Y'));
        $year = $year >= 2000 && $year <= 2100 ? $year : (int)$now->format('Y');
        $month = (int)$request->query('month', $now->format('n'));
        $month = $month >= 1 && $month <= 12 ? $month : (int)$now->format('n');
        $from = $to = null;
        if ($view === 'year') {
            $from = new \DateTimeImmutable($year . '-01-01 00:00:00', $tz);
            $to = $from->modify('+1 year');
        } elseif ($view === 'month') {
            $from = new \DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $year, $month), $tz);
            $to = $from->modify('+1 month');
        } elseif ($view === 'custom') {
            $a = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$request->query('start'), $tz);
            $b = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)$request->query('end'), $tz);
            if ($a && $b && $a <= $b) {
                $from = $a;
                $to = $b->modify('+1 day');
            } else {
                $view = '';
            }
        }
        $inPeriod = array_values(array_filter($orders, function ($o) use ($from, $to) {
            $at = $o['createdAt'] ?? null;
            return !$from || ($at instanceof \DateTimeInterface && $at >= $from && $at < $to);
        }));
        $paid = array_values(array_filter($inPeriod, function ($o) { return ($o['status'] ?? '') === 'paid'; }));
        $totals = EventSalesController::totals($inPeriod);
        // the charts show one currency: the one with the most sales
        $currency = '';
        foreach ($totals as $cur => $t) {
            if ($currency === '' || $t['total'] > $totals[$currency]['total']) {
                $currency = (string)$cur;
            }
        }
        $chartYear = $view === 'custom' && $from ? (int)$from->format('Y') : ($view !== '' ? $year : (int)$now->format('Y'));
        $sales = array_fill(0, 12, 0);
        $commission = array_fill(0, 12, 0);
        foreach ($orders as $o) {
            $at = $o['createdAt'] ?? null;
            if (($o['status'] ?? '') !== 'paid' || (string)($o['currency'] ?? '') !== $currency || !$at instanceof \DateTimeInterface) {
                continue;
            }
            $local = \DateTimeImmutable::createFromInterface($at)->setTimezone($tz);
            if ((int)$local->format('Y') === $chartYear) {
                $m = (int)$local->format('n') - 1;
                $sales[$m] += is_numeric($o['total'] ?? null) ? $o['total'] : 0;
                $commission[$m] += is_numeric($o['commission'] ?? null) ? $o['commission'] : 0;
            }
        }
        $status = ['paid' => 0, 'refunded' => 0, 'canceled' => 0];
        foreach ($inPeriod as $o) {
            $st = (string)($o['status'] ?? '');
            if (isset($status[$st])) {
                $status[$st]++;
            }
        }
        // top events and organizers of the period, by tickets sold
        $titles = array_column($events, 'title', 'id');
        $topEvents = [];
        $topOrganizers = [];
        foreach ($paid as $o) {
            $e = (string)($o['eventId'] ?? '');
            $topEvents[$e] = $topEvents[$e] ?? ['id' => $e, 'name' => $titles[$e] ?? ($o['eventTitle'] ?? $e), 'tickets' => 0, 'amount' => 0, 'currency' => $o['currency'] ?? ''];
            $topEvents[$e]['tickets'] += (int)($o['quantity'] ?? 0);
            $topEvents[$e]['amount'] += is_numeric($o['total'] ?? null) ? $o['total'] : 0;
            $g = (string)($o['organizerId'] ?? '');
            if ($g !== '') {
                $topOrganizers[$g] = $topOrganizers[$g] ?? ['id' => $g, 'name' => $organizers[$g]['name'] ?? $g, 'tickets' => 0, 'amount' => 0, 'currency' => $o['currency'] ?? ''];
                $topOrganizers[$g]['tickets'] += (int)($o['quantity'] ?? 0);
                $topOrganizers[$g]['amount'] += is_numeric($o['organizerAmount'] ?? null) ? $o['organizerAmount'] : 0;
            }
        }
        $byTickets = function ($a, $b) { return $b['tickets'] <=> $a['tickets'] ?: $b['amount'] <=> $a['amount']; };
        usort($topEvents, $byTickets);
        usort($topOrganizers, $byTickets);
        $upcoming = array_filter($events, function ($e) use ($now) {
            return ($e['startAt'] ?? null) instanceof \DateTimeInterface && $e['startAt'] >= $now && ($e['status'] ?? 'active') !== 'canceled';
        });
        $latest = array_slice($inPeriod, 0, 10);
        return view('events.dashboard', [
            'sectionName' => $sections[$sectionId] ?? '',
            'serviceType' => (string)($section['data']['serviceType'] ?? 'Event Service'),
            'filter' => ['view' => $view, 'year' => $year, 'month' => $month, 'start' => $view === 'custom' ? $from->format('Y-m-d') : '',
                'end' => $view === 'custom' ? $to->modify('-1 day')->format('Y-m-d') : ''],
            'years' => range((int)$now->format('Y'), (int)$now->format('Y') - 5),
            'totals' => $totals,
            'currency' => $currency,
            'ordersCount' => count($inPeriod),
            'ticketsSold' => array_sum(array_map(function ($o) { return (int)($o['quantity'] ?? 0); }, $paid)),
            'eventCount' => count($events),
            'upcomingCount' => count($upcoming),
            'organizerCount' => count(array_filter($organizers, function ($o) { return ($o['isActive'] ?? true) !== false; })),
            'status' => $status,
            'chartYear' => $chartYear,
            'sales' => $sales,
            'commission' => $commission,
            'topEvents' => array_slice($topEvents, 0, 5),
            'topOrganizers' => array_slice($topOrganizers, 0, 5),
            'latest' => $latest,
            'names' => EventSalesController::customerNames($db, $latest),
            'error' => $error,
        ]);
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $error = null;
        $rows = [];
        $sections = [];
        $categories = [];
        $regions = [];
        try {
            $sections = EventTickets::sections($db);
            $rows = $this->visibleEvents($db, EventTickets::currentSection($sections));
            $categories = $this->names($db, 'event_categories', 'title');
            $regions = $this->regions($db);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }
        $all = $rows;
        $f = [
            'status' => (string)$request->query('status', ''),
            'category' => (string)$request->query('category', ''),
            'q' => trim((string)$request->query('q', '')),
        ];
        $rows = array_values(array_filter($rows, function ($e) use ($f) {
            if ($f['status'] === 'draft' ? !empty($e['isPublished']) : ($f['status'] !== '' && EventTickets::availability($e) !== $f['status'])) {
                return false;
            }
            if ($f['category'] !== '' && ($e['categoryId'] ?? '') !== $f['category']) {
                return false;
            }
            return $f['q'] === '' || mb_stripos(($e['title'] ?? '') . ' ' . ($e['venueName'] ?? ''), $f['q']) !== false;
        }));
        usort($rows, function ($a, $b) {
            $x = $a['startAt'] ?? null;
            $y = $b['startAt'] ?? null;
            return ($y instanceof \DateTimeInterface ? $y->getTimestamp() : 0) <=> ($x instanceof \DateTimeInterface ? $x->getTimestamp() : 0);
        });
        $summary = ['total' => count($all), 'onSale' => 0, 'tickets' => 0, 'stopped' => 0];   // the cards above the list
        foreach ($all as $e) {
            $state = EventTickets::availability($e);
            $summary['onSale'] += in_array($state, ['available', 'almost_sold_out'], true) && !empty($e['isPublished']) ? 1 : 0;
            $summary['stopped'] += in_array($state, ['canceled', 'postponed'], true) ? 1 : 0;
            $summary['tickets'] += (int)($e['ticketsSold'] ?? 0);
        }
        return view('events.index', compact('rows', 'categories', 'regions', 'sections', 'f', 'error', 'summary'));
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit($id)
    {
        $event = $this->event($id);
        if (!$event) {
            return redirect()->route('events')->with('event_error', trans('lang.event_not_found'));
        }
        return $this->form($event);
    }

    public function show($id)
    {
        $event = $this->event($id);
        if (!$event) {
            return redirect()->route('events')->with('event_error', trans('lang.event_not_found'));
        }
        $db = app(Firestore::class);
        $orders = [];
        $error = null;
        $section = null;
        $organizer = null;
        try {
            $section = $db->get('sections/' . ($event['sectionId'] ?? '_'));
            $organizer = preg_match(EventTickets::ID, (string)($event['organizerId'] ?? '')) ? $db->get('event_organizers/' . $event['organizerId']) : null;
            foreach ($db->query('event_orders', [['eventId', '==', $event['id']]], [], 1000) as $r) {
                $orders[] = $r['data'] + ['id' => $r['id']];
            }
            usort($orders, [EventSalesController::class, 'newestFirst']);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }
        $regions = $this->regions($db);
        return view('events.show', [
            'event' => $event,
            'types' => EventTickets::types($event),
            'availability' => EventTickets::availability($event),
            'commission' => EventTickets::commission($event, $section['data'] ?? null),
            'orders' => $orders,
            'totals' => EventSalesController::totals($orders),
            'names' => EventSalesController::customerNames($db, $orders),
            'regionName' => $regions[$event['regionId'] ?? '']['name'] ?? ($event['regionId'] ?? ''),
            'sectionName' => $section['data']['name'] ?? '',
            'organizer' => $organizer['data'] ?? [],
            'paidLeft' => count(array_filter($orders, function ($o) { return ($o['status'] ?? '') === 'paid'; })),
            'error' => $error,
        ]);
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function update(Request $request, $id)
    {
        if (!$this->event($id)) {
            return redirect()->route('events')->with('event_error', trans('lang.event_not_found'));
        }
        return $this->save($request, $id);
    }

    public function destroy($id)
    {
        $event = $this->event($id);
        if (!$event) {
            return redirect()->route('events')->with('event_error', trans('lang.event_not_found'));
        }
        $db = app(Firestore::class);
        if ((int)($event['ticketsSold'] ?? 0) > 0 || $db->query('event_orders', [['eventId', '==', $event['id']]], [], 1)) {
            return redirect()->route('events')->with('event_error', trans('lang.event_has_sales'));
        }
        $db->batch([$db->write('delete', 'events/' . $event['id'], [])]);
        return redirect()->route('events')->with('event_ok', trans('lang.event_deleted'));
    }

    /** The Published / Featured switches of the list: POST field (isPublished|isFeatured), value (1|0). JSON. */
    public function toggle(Request $request, $id)
    {
        $field = (string)$request->input('field');
        if (!in_array($field, ['isPublished', 'isFeatured'], true) || !($event = $this->event($id))) {
            return response()->json(['ok' => false, 'message' => trans('lang.event_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db = app(Firestore::class);
        $db->batch([$db->write('update', 'events/' . $event['id'], [$field => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on,
            'message' => trans('lang.event_switch_' . ($field === 'isPublished' ? 'published' : 'featured') . '_' . ($on ? 'on' : 'off'), ['name' => $event['title'] ?? ''])]);
    }

    /** Deletes the chosen events that have no sales. JSON: deleted, skipped, message. */
    public function destroyMany(Request $request)
    {
        $db = app(Firestore::class);
        $deleted = 0;
        $skipped = [];
        foreach (array_slice(array_unique(array_filter((array)$request->input('ids', []), 'is_string')), 0, 200) as $id) {
            $event = $this->event($id);
            if (!$event) {
                continue;
            }
            if ((int)($event['ticketsSold'] ?? 0) > 0 || $db->query('event_orders', [['eventId', '==', $event['id']]], [], 1)) {
                $skipped[] = (string)($event['title'] ?? $id);
                continue;
            }
            $db->batch([$db->write('delete', 'events/' . $event['id'], [])]);
            $deleted++;
        }
        return response()->json(['ok' => true, 'deleted' => $deleted, 'skipped' => $skipped,
            'message' => trans('lang.event_deleted_n', ['n' => $deleted]) . ($skipped ? ' ' . trans('lang.event_not_deleted_sales', ['names' => implode(', ', $skipped)]) : '')]);
    }

    // ------------------------------------------------------------------------------------------------------------

    private function form($event)
    {
        $db = app(Firestore::class);
        $sections = EventTickets::sections($db);
        $regions = $this->regions($db);
        return view('events.form', [
            'event' => $event,
            'types' => $event ? EventTickets::types($event) : [],
            'sections' => $sections,
            'currentSection' => EventTickets::currentSection($sections),
            'sectionName' => $sections[$event['sectionId'] ?? ''] ?? ($sections[EventTickets::currentSection($sections)] ?? (reset($sections) ?: '')),
            'regions' => $regions,
            'categories' => $this->names($db, 'event_categories', 'title', $event['categoryId'] ?? null),
            'organizers' => $this->names($db, 'event_organizers', 'name', $event['organizerId'] ?? null),
            'tz' => $event['timezone'] ?? config('app.timezone'),
        ]);
    }

    private function save(Request $request, $id)
    {
        $db = app(Firestore::class);
        $sections = EventTickets::sections($db);
        $regions = $this->regions($db);
        $existing = $id ? $this->event($id) : null;   // its current category / organizer stay allowed when switched off
        $categories = $this->names($db, 'event_categories', 'title', $existing['categoryId'] ?? null);
        $organizers = $this->names($db, 'event_organizers', 'name', $existing['organizerId'] ?? null);
        $text = 'nullable|string|max:5000';
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'regionId' => ['required', 'string', function ($a, $v, $fail) use ($regions) { if (!isset($regions[$v])) { $fail(trans('lang.event_bad_region')); } }],
            'categoryId' => ['required', 'string', function ($a, $v, $fail) use ($categories) { if (!isset($categories[$v])) { $fail(trans('lang.event_bad_category')); } }],
            'organizerId' => ['required', 'string', function ($a, $v, $fail) use ($organizers) { if (!isset($organizers[$v])) { $fail(trans('lang.event_bad_organizer')); } }],
            'image' => ['required', 'string', 'max:1000', 'regex:#^https://#i'],
            'eventDate' => 'required|date_format:Y-m-d',
            'startTime' => 'required|date_format:H:i',
            'endTime' => 'nullable|date_format:H:i',
            'endDate' => 'nullable|date_format:Y-m-d',
            'venueName' => 'required|string|max:150',
            'venueAddress' => 'nullable|string|max:300',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => $text, 'program' => $text, 'accessInfo' => $text, 'practicalInfo' => $text, 'conditions' => $text,
            'status' => 'required|in:' . implode(',', EventTickets::STATUSES),
            'statusNote' => 'nullable|string|max:300',
            'maxPerOrder' => 'required|integer|min:1|max:100',
            'commission_mode' => 'required|in:section,percentage,fixed',
            'commission_value' => 'nullable|required_unless:commission_mode,section|numeric|min:0|max:100000000',
            'tt_name' => 'required|array|min:1|max:20',
            'tt_name.*' => 'required|string|max:60',
            'tt_price' => 'required|array',
            'tt_price.*' => 'required|numeric|min:0|max:100000000',
            'tt_quantity' => 'required|array',
            'tt_quantity.*' => 'required|integer|min:1|max:1000000',
            'tt_id' => 'nullable|array',
            'tt_id.*' => ['nullable', 'string', 'regex:' . EventTickets::ID],
            'tt_active' => 'nullable|array',
            'tt_active.*' => 'nullable|in:0,1',
            'doc_name' => 'nullable|array|max:10',
            'doc_name.*' => 'nullable|string|max:120',
            'doc_url' => 'nullable|array|max:10',
            'doc_url.*' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
        ], [], [
            'tt_name.*' => trans('lang.event_ticket_type'), 'tt_price.*' => trans('lang.price'), 'tt_quantity.*' => trans('lang.event_quantity'),
        ]);
        $fail = function ($field, $msg) { throw ValidationException::withMessages([$field => $msg]); };
        if ($data['commission_mode'] === 'percentage' && (float)$data['commission_value'] > 100) {
            $fail('commission_value', trans('lang.event_commission_max'));
        }
        // the event belongs to its Event section: its own, else the one chosen in the header, else the only / first one
        $sectionId = (string)($existing['sectionId'] ?? '');
        if (!isset($sections[$sectionId])) {
            $sectionId = EventTickets::currentSection($sections) ?: (string)array_key_first($sections);
        }
        if ($sectionId === '' || !isset($sections[$sectionId])) {
            $fail('title', trans('lang.event_no_section'));
        }
        // one date, a start time and an end time; an end at or before the start ends after midnight (21:00 - 00:00);
        // an end date only for an event over several days
        $tz = EventTickets::timezoneFor($regions[$data['regionId']]['countryCode'] ?? '');
        $zone = new \DateTimeZone($tz);
        $start = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $data['eventDate'] . ' ' . $data['startTime'], $zone);
        $end = null;
        if (!empty($data['endTime'])) {
            $endDay = !empty($data['endDate']) ? $data['endDate'] : $data['eventDate'];
            $end = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $endDay . ' ' . $data['endTime'], $zone);
            if (empty($data['endDate']) && $end <= $start) {
                $end = $end->modify('+1 day');
            }
            if ($end <= $start) {
                $fail('endTime', trans('lang.event_end_before_start'));
            }
        } elseif (!empty($data['endDate'])) {
            $fail('endTime', trans('lang.event_end_time_required'));
        }

        // ticket types from the rows of the form
        $posted = [];
        $names = array_values($data['tt_name']);
        foreach ($names as $i => $name) {
            $tid = (string)($data['tt_id'][$i] ?? '');
            $tid = $tid !== '' ? $tid : 'tt_' . strtolower(EventCategoryController::newId());
            if (isset($posted[$tid])) {
                $fail('tt_name', trans('lang.event_ticket_types_invalid'));
            }
            $price = $data['tt_price'][$i] ?? null;
            $qty = $data['tt_quantity'][$i] ?? null;
            if ($price === null || $qty === null) {
                $fail('tt_name', trans('lang.event_ticket_types_invalid'));
            }
            $posted[$tid] = ['id' => $tid, 'name' => trim($name), 'price' => $price + 0, 'quantity' => (int)$qty,
                'order' => $i, 'isActive' => ($data['tt_active'][$i] ?? '1') === '1'];
        }
        $docs = [];
        foreach (array_values($data['doc_url'] ?? []) as $i => $url) {
            if ((string)$url !== '') {
                $docs[] = ['name' => trim((string)($data['doc_name'][$i] ?? '')) ?: basename(parse_url($url, PHP_URL_PATH) ?: 'document.pdf'), 'url' => $url];
            }
        }

        $id = $id ?: EventCategoryController::newId();
        $currency = $regions[$data['regionId']]['currency'] ?? '';
        $commission = $data['commission_mode'] === 'section' ? null
            : ['type' => $data['commission_mode'], 'value' => (float)$data['commission_value']];
        $db->transaction(function ($t) use ($id, $data, $sectionId, $posted, $docs, $start, $end, $tz, $currency, $commission, $categories, $organizers, $request, $fail) {
            $old = $t->get('events/' . $id);
            if (($old['data']['status'] ?? '') === 'canceled' && $data['status'] !== 'canceled') {
                $fail('status', trans('lang.event_canceled_final'));   // its buyers are refunded
            }
            $types = [];
            foreach ((array)($old['data']['ticketTypes'] ?? []) as $tid => $ot) {
                $sold = (int)($ot['sold'] ?? 0);
                if (!isset($posted[$tid])) {
                    if ($sold > 0) {   // a type with tickets sold is closed, never removed
                        $fail('tt_name', trans('lang.event_type_sold_remove', ['name' => $ot['name'] ?? $tid, 'sold' => $sold]));
                    }
                    continue;
                }
                if ($posted[$tid]['quantity'] < $sold) {
                    $fail('tt_quantity', trans('lang.event_quantity_below_sold', ['name' => $posted[$tid]['name'], 'sold' => $sold]));
                }
                $types[$tid] = $posted[$tid] + ['sold' => $sold];
            }
            foreach ($posted as $tid => $pt) {
                if (!isset($types[$tid])) {
                    $types[$tid] = $pt + ['sold' => 0];
                }
            }
            $total = 0;
            $sold = 0;
            foreach ($types as $tt) {
                $sold += $tt['sold'];
                if ($tt['isActive']) {
                    $total += $tt['quantity'];
                }
            }
            $o = $old['data'] ?? [];
            $doc = [
                'id' => $id,
                'sectionId' => $sectionId,
                'regionId' => $data['regionId'],
                'currency' => $currency,
                'timezone' => $tz,
                'categoryId' => $data['categoryId'],
                'categoryName' => $categories[$data['categoryId']]['name'],
                'organizerId' => $data['organizerId'],
                'organizerName' => $organizers[$data['organizerId']]['name'],
                'title' => trim($data['title']),
                'image' => $data['image'],
                'startAt' => $start,
                'endAt' => $end,
                'venueName' => trim($data['venueName']),
                'venueAddress' => trim((string)($data['venueAddress'] ?? '')),
                'latitude' => isset($data['latitude']) && $data['latitude'] !== '' ? (float)$data['latitude'] : null,
                'longitude' => isset($data['longitude']) && $data['longitude'] !== '' ? (float)$data['longitude'] : null,
                'description' => trim((string)($data['description'] ?? '')),
                'program' => trim((string)($data['program'] ?? '')),
                'accessInfo' => trim((string)($data['accessInfo'] ?? '')),
                'practicalInfo' => trim((string)($data['practicalInfo'] ?? '')),
                'conditions' => trim((string)($data['conditions'] ?? '')),
                'documents' => $docs,
                'ticketTypes' => Value::map($types),
                'fromPrice' => EventTickets::fromPrice($types),
                'totalQuantity' => $total,
                'ticketsSold' => $sold,
                'commission' => $commission,
                'status' => $data['status'],
                'statusNote' => trim((string)($data['statusNote'] ?? '')),
                'isPublished' => $request->boolean('isPublished'),
                'isFeatured' => $request->boolean('isFeatured'),
                'maxPerOrder' => (int)$data['maxPerOrder'],
                'createdAt' => $o['createdAt'] ?? Value::serverTimestamp(),
                'updatedAt' => Value::serverTimestamp(),
            ];
            if ($o && ($o['status'] ?? 'active') !== $data['status']) {
                $doc['statusChangedAt'] = Value::serverTimestamp();
            } elseif (isset($o['statusChangedAt'])) {
                $doc['statusChangedAt'] = $o['statusChangedAt'];
            }
            $t->set('events/' . $id, $doc);
        });
        if ($data['status'] === 'canceled') {   // decision 30 Nov: every paid order refunded to the wallet
            return $this->refundAndRedirect($db, $id, trans('lang.event_saved'));
        }
        return redirect()->route('events.show', $id)->with('event_ok', trans('lang.event_saved'));
    }

    /** A canceled event: refunds the paid orders still left (after a failure, or bought while it was being canceled). */
    public function refund($id)
    {
        $event = $this->event($id);
        if (!$event) {
            return redirect()->route('events')->with('event_error', trans('lang.event_not_found'));
        }
        if (($event['status'] ?? '') !== 'canceled') {
            return redirect()->route('events.show', $id)->with('event_error', trans('lang.event_refund_not_canceled'));
        }
        return $this->refundAndRedirect(app(Firestore::class), $event['id'], '');
    }

    private function refundAndRedirect(Firestore $db, $id, $prefix)
    {
        $res = EventRefunds::refundEvent($db, $id, 'admin:' . (auth()->id() ?? ''));
        $parts = [];
        foreach ($res['amount'] as $cur => $sum) {
            $parts[] = EventTickets::amount($sum, $cur);
        }
        $msg = trim($prefix . ' ' . trans('lang.event_refunded', ['n' => $res['refunded'], 'amount' => $parts ? implode(', ', $parts) : '0']));
        $redirect = redirect()->route('events.show', $id)->with('event_ok', $msg);
        if ($res['failed']) {
            $redirect->with('event_error', trans('lang.event_refund_failed', ['n' => count($res['failed'])]));
        }
        return $redirect;
    }

    /** The event, when it exists and this admin may work in its region. */
    private function event($id)
    {
        if (!is_string($id) || !preg_match(EventTickets::ID, $id)) {
            return null;
        }
        $doc = app(Firestore::class)->get('events/' . $id);
        if (!$doc) {
            return null;
        }
        $allowed = Regions::allowedIds();
        if ($allowed && !in_array($doc['data']['regionId'] ?? '', $allowed, true)) {
            return null;
        }
        return $doc['data'] + ['id' => $doc['id']];
    }

    /** Events of the section (all Event sections when none is chosen), in this admin's regions. */
    private function visibleEvents(Firestore $db, $sectionId)
    {
        $allowed = Regions::allowedIds();
        $out = [];
        foreach ($db->query('events', $sectionId !== '' ? [['sectionId', '==', $sectionId]] : [], [], 2000) as $r) {
            if ($allowed && !in_array($r['data']['regionId'] ?? '', $allowed, true)) {
                continue;
            }
            $out[] = $r['data'] + ['id' => $r['id']];
        }
        return $out;
    }

    /** The regions this admin may use: id => region data (+ currency). */
    private function regions(Firestore $db)
    {
        try {
            return (new Regions($db))->visible(false);
        } catch (\Throwable $e) {
            report($e);
            return [];
        }
    }

    /** id => ['name', 'isActive'] of the active ones (and $keep, the record's current one). */
    private function names(Firestore $db, $collection, $field, $keep = null)
    {
        $out = [];
        foreach ($db->query($collection) as $r) {
            $active = ($r['data']['isActive'] ?? true) !== false;
            if ($active || $r['id'] === $keep) {
                $out[$r['id']] = ['name' => (string)($r['data'][$field] ?? $r['id']), 'isActive' => $active];
            }
        }
        uasort($out, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
        return $out;
    }
}
