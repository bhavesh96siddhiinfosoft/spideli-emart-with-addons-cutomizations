<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\Carpool;
use Illuminate\Http\Request;

/**
 * Carpool > Parcel requests (OF3 b second pass, user 10 Dec; D24, from Quishiba): what senders need to send (from, to, date
 * window, item type, quantity, contents, budget) and the offers travellers make on their rides. Accepting an offer is
 * paid by the sender on the website (held by Spideli) and becomes an accepted parcel. The admin follows them and may
 * close an abusive request.
 */
class CarpoolRequestController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $users = $offerCounts = [];
        $error = null;
        try {
            $sectionId = Carpool::currentSection(Carpool::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query('carpool_parcel_requests', [], [], 5000) as $r) {
                if (Carpool::visible($r['data'], $sectionId, $allowed)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            foreach ($db->query('carpool_parcel_offers', [], [], 10000) as $o) {
                $rid = (string)($o['data']['requestId'] ?? '');
                $offerCounts[$rid] = ($offerCounts[$rid] ?? 0) + 1;
            }
            $users = CarpoolRideController::users($db, array_column($rows, 'senderId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : '';
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($status, $now) { return self::state($r, $now) === $status; }));
        }
        usort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return view('carpool.requests.index', compact('rows', 'users', 'offerCounts', 'status', 'error', 'now'));
    }

    public function show($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(Carpool::ID, (string)$id) ? $db->get('carpool_parcel_requests/' . $id) : null;
        if (!$doc || !Carpool::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('cp.requests')->with('cp_error', trans('lang.cp_not_found'));
        }
        $req = $doc['data'] + ['id' => $id];
        $offers = [];
        foreach ($db->query('carpool_parcel_offers', [['requestId', '==', $id]], [], 500) as $o) {
            $offers[] = $o['data'] + ['id' => $o['id']];
        }
        usort($offers, function ($a, $b) { return self::ts($a['createdAt'] ?? null) <=> self::ts($b['createdAt'] ?? null); });
        $users = CarpoolRideController::users($db, array_merge([$req['senderId'] ?? ''], array_column($offers, 'travellerId')));
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        return view('carpool.requests.show', compact('req', 'offers', 'users', 'now'));
    }

    /** Closes an open request (abuse); a reason is required. Nothing was paid on an open request. */
    public function cancel(Request $request, $id)
    {
        $reason = trim((string)$request->input('reason'));
        if ($reason === '') {
            return back()->with('cp_error', trans('lang.cp_reason_required'));
        }
        $db = app(Firestore::class);
        $ok = preg_match(Carpool::ID, (string)$id) && $db->transaction(function ($t) use ($id, $reason) {
            $doc = $t->get('carpool_parcel_requests/' . $id);
            if (!$doc || ($doc['data']['status'] ?? 'open') !== 'open') {
                return false;
            }
            $v = \App\Finance\Value::serverTimestamp();
            $t->update('carpool_parcel_requests/' . $id, ['status' => 'cancelled', 'cancelledBy' => 'admin', 'cancelReason' => mb_substr($reason, 0, 300),
                'cancelledByAdmin' => (string)optional(auth()->user())->email, 'cancelledAt' => $v, 'updatedAt' => $v]);
            return true;
        });
        return back()->with($ok ? 'cp_ok' : 'cp_error', trans($ok ? 'lang.cp_request_closed' : 'lang.cp_request_not_open'));
    }

    const STATUSES = ['open', 'accepted', 'cancelled', 'expired'];

    /** open | accepted | cancelled | expired (an open request past its last date). */
    public static function state(array $r, \DateTimeInterface $now)
    {
        $st = in_array($r['status'] ?? 'open', ['open', 'accepted', 'cancelled'], true) ? ($r['status'] ?? 'open') : 'open';
        $to = ($r['dateTo'] ?? null) instanceof \DateTimeInterface ? $r['dateTo'] : null;
        return $st === 'open' && $to && $to->getTimestamp() < $now->getTimestamp() ? 'expired' : $st;
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
