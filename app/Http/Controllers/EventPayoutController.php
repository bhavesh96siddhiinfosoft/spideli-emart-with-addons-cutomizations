<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Finance\Value;
use App\Helpers\EventTickets;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * F5 (decision 30 Nov): Event Management > Organizer payouts. The admin pays each organizer's share by hand (bank,
 * mobile money...) and records it here: event_organizer_payouts/{id} {organizerId, organizerName, regionId, currency,
 * amount, reference, note, createdBy, createdAt}. Owed = the organizer's share of the paid orders of a region
 * (event_orders.organizerAmount, status "paid") - what was already recorded. Never more than owed (checked in a
 * transaction, so two admins cannot pay the same amount twice).
 */
class EventPayoutController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $db = app(Firestore::class);
        $error = null;
        $rows = [];
        $history = [];
        try {
            $allowed = Regions::allowedIds();
            $orders = array_map(function ($r) { return $r['data']; }, $db->query('event_orders', [['status', '==', 'paid']], [], 20000));
            $payouts = array_map(function ($r) { return $r['data'] + ['id' => $r['id']]; }, $db->query('event_organizer_payouts', [], [], 5000));
            $keep = function ($regionId) use ($allowed) { return !$allowed || in_array($regionId, $allowed, true); };
            $orders = array_filter($orders, function ($o) use ($keep) { return $keep($o['regionId'] ?? ''); });
            $history = array_values(array_filter($payouts, function ($p) use ($keep) { return $keep($p['regionId'] ?? ''); }));
            $rows = self::balances($orders, $history);
            usort($history, [EventSalesController::class, 'newestFirst']);
            $names = [];
            foreach ($db->query('event_organizers') as $r) {
                $names[$r['id']] = (string)($r['data']['name'] ?? $r['id']);
            }
            $regions = (new Regions($db))->all();
            foreach ($rows as &$row) {
                $row['organizerName'] = $names[$row['organizerId']] ?? $row['organizerId'];
                $row['regionName'] = $regions[$row['regionId']]['name'] ?? $row['regionId'];
            }
            unset($row);
            foreach ($history as &$h) {
                $h['regionName'] = $regions[$h['regionId'] ?? '']['name'] ?? ($h['regionId'] ?? '');
            }
            unset($h);
            usort($rows, function ($a, $b) { return $b['owed'] <=> $a['owed'] ?: strcasecmp($a['organizerName'], $b['organizerName']); });
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }
        return view('events.payouts', ['rows' => $rows, 'history' => array_slice($history, 0, 500), 'error' => $error]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'organizerId' => ['required', 'string', 'regex:' . EventTickets::ID],
            'regionId' => ['required', 'string', 'regex:' . EventTickets::ID],
            'amount' => 'required|numeric|min:0.01|max:1000000000',
            'reference' => 'nullable|string|max:120',
            'note' => 'nullable|string|max:300',
        ]);
        $allowed = Regions::allowedIds();
        if ($allowed && !in_array($data['regionId'], $allowed, true)) {
            throw ValidationException::withMessages(['regionId' => trans('lang.event_bad_region')]);
        }
        $db = app(Firestore::class);
        $admin = auth()->user();
        $id = 'evp_' . EventCategoryController::newId();
        $amount = round((float)$data['amount'], 2);
        $db->transaction(function ($t) use ($data, $amount, $id, $admin) {
            $orders = array_map(function ($r) { return $r['data']; }, $t->query('event_orders', [['organizerId', '==', $data['organizerId']]], [], 20000));
            $payouts = array_map(function ($r) { return $r['data']; }, $t->query('event_organizer_payouts', [['organizerId', '==', $data['organizerId']]], [], 5000));
            $orders = array_filter($orders, function ($o) use ($data) { return ($o['status'] ?? '') === 'paid' && ($o['regionId'] ?? '') === $data['regionId']; });
            $payouts = array_filter($payouts, function ($p) use ($data) { return ($p['regionId'] ?? '') === $data['regionId']; });
            $row = self::balances($orders, $payouts)[$data['organizerId'] . '|' . $data['regionId']] ?? null;
            if (!$row || $amount > round($row['owed'], 2) + 0.001) {
                throw ValidationException::withMessages(['amount' => trans('lang.event_payout_too_much', ['owed' => EventTickets::amount($row['owed'] ?? 0, $row['currency'] ?? '')])]);
            }
            $org = $t->get('event_organizers/' . $data['organizerId']);
            $t->create('event_organizer_payouts/' . $id, [
                'id' => $id, 'organizerId' => $data['organizerId'], 'organizerName' => (string)($org['data']['name'] ?? $data['organizerId']),
                'regionId' => $data['regionId'], 'currency' => $row['currency'], 'amount' => $amount,
                'reference' => trim((string)($data['reference'] ?? '')), 'note' => trim((string)($data['note'] ?? '')),
                'createdBy' => $admin ? trim(($admin->name ?? '') . ' (#' . $admin->id . ')') : '', 'createdAt' => Value::serverTimestamp(),
            ]);
        });
        return redirect()->route('event-payouts')->with('event_ok', trans('lang.event_payout_saved'));
    }

    /** "organizerId|regionId" => [organizerId, regionId, currency, orders, earned, paid, owed]; paid orders only. */
    public static function balances($orders, $payouts)
    {
        $rows = [];
        $row = function ($org, $region, $cur) use (&$rows) {
            $k = $org . '|' . $region;
            if (!isset($rows[$k])) {
                $rows[$k] = ['organizerId' => $org, 'regionId' => $region, 'currency' => $cur, 'orders' => 0, 'earned' => 0.0, 'paid' => 0.0, 'owed' => 0.0];
            }
            return $k;
        };
        foreach ($orders as $o) {
            if (($o['status'] ?? '') !== 'paid' || (string)($o['organizerId'] ?? '') === '') {
                continue;
            }
            $k = $row((string)$o['organizerId'], (string)($o['regionId'] ?? ''), (string)($o['currency'] ?? ''));
            $rows[$k]['orders']++;
            $rows[$k]['earned'] += is_numeric($o['organizerAmount'] ?? null) ? (float)$o['organizerAmount'] : 0;
        }
        foreach ($payouts as $p) {
            $k = $row((string)($p['organizerId'] ?? ''), (string)($p['regionId'] ?? ''), (string)($p['currency'] ?? ''));
            $rows[$k]['paid'] += is_numeric($p['amount'] ?? null) ? (float)$p['amount'] : 0;
        }
        foreach ($rows as &$r) {
            $r['owed'] = round($r['earned'] - $r['paid'], 2);
        }
        unset($r);
        return $rows;
    }
}
