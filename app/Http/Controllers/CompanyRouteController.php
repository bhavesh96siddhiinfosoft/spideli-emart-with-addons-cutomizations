<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\CompanyRoutes;
use Illuminate\Http\Request;

/**
 * Company Owners > Company routes / Handovers (Carpool OF3 c, user 9 Dec; D17–D21): the routes delivery companies publish
 * in the driver app, and the parcel orders one company hands to another's route. The admin follows them, cancels a paid
 * handover (company A refunded) or marks it delivered (company B paid). The money moves in company:handovers.
 */
class CompanyRouteController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $owners = $counts = [];
        $error = null;
        try {
            $allowed = Regions::allowedIds();
            foreach ($db->query('company_routes', [], [], 5000) as $r) {
                if (!$allowed || in_array($r['data']['regionId'] ?? '', $allowed, true)) {
                    $rows[] = $r['data'] + ['id' => $r['id']];
                }
            }
            foreach ($db->query('company_handovers', [], [], 5000) as $h) {
                $rid = (string)($h['data']['routeId'] ?? '');
                $counts[$rid] = ($counts[$rid] ?? 0) + 1;
            }
            $owners = CompanyRoutes::many($db, 'users', array_column($rows, 'ownerId'));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cr_read_error');
        }
        $status = in_array($request->query('status'), CompanyRoutes::ROUTE_STATUSES, true) ? $request->query('status') : '';
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($r) use ($status) { return ($r['status'] ?? 'published') === $status; }));
        }
        usort($rows, function ($a, $b) { return self::ts($b['departureAt'] ?? null) <=> self::ts($a['departureAt'] ?? null); });
        return view('company_routes.index', compact('rows', 'owners', 'counts', 'status', 'error'));
    }

    public function show($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(CompanyRoutes::ID, (string)$id) ? $db->get('company_routes/' . $id) : null;
        $allowed = Regions::allowedIds();
        if (!$doc || ($allowed && !in_array($doc['data']['regionId'] ?? '', $allowed, true))) {
            return redirect()->route('company.routes')->with('cr_error', trans('lang.cr_not_found'));
        }
        $route = $doc['data'] + ['id' => $id];
        $handovers = [];
        foreach ($db->query('company_handovers', [['routeId', '==', $id]], [], 1000) as $h) {
            $handovers[] = $h['data'] + ['id' => $h['id']];
        }
        $owners = CompanyRoutes::many($db, 'users', array_merge([$route['ownerId'] ?? ''], array_column($handovers, 'fromOwnerId'), array_column($handovers, 'toOwnerId')));
        return view('company_routes.show', compact('route', 'handovers', 'owners'));
    }

    public function handovers(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $owners = $routes = [];
        $error = null;
        try {
            foreach ($db->query('company_handovers', [], [], 5000) as $h) {
                $rows[] = $h['data'] + ['id' => $h['id']];
            }
            $routes = CompanyRoutes::many($db, 'company_routes', array_column($rows, 'routeId'));
            $allowed = Regions::allowedIds();
            if ($allowed) {
                $rows = array_values(array_filter($rows, function ($h) use ($routes, $allowed) { return in_array($routes[$h['routeId'] ?? '']['regionId'] ?? '', $allowed, true); }));
            }
            $owners = CompanyRoutes::many($db, 'users', array_merge(array_column($rows, 'fromOwnerId'), array_column($rows, 'toOwnerId')));
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cr_read_error');
        }
        $status = in_array($request->query('status'), CompanyRoutes::STATUSES, true) ? $request->query('status') : '';
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($h) use ($status) { return ($h['status'] ?? '') === $status; }));
        }
        usort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return view('company_routes.handovers', compact('rows', 'owners', 'routes', 'status', 'error'));
    }

    /** Cancels a handover not yet delivered (a reason is required); a paid one is refunded to company A by the next run. */
    public function cancel(Request $request, $id)
    {
        $reason = trim((string)$request->input('reason'));
        if ($reason === '') {
            return back()->with('cr_error', trans('lang.cr_reason_required'));
        }
        $ok = preg_match(CompanyRoutes::ID, (string)$id) && CompanyRoutes::cancel(app(Firestore::class), $id, $reason, (string)optional(auth()->user())->email);
        return back()->with($ok ? 'cr_ok' : 'cr_error', trans($ok ? 'lang.cr_cancelled' : 'lang.cr_cannot_cancel'));
    }

    /** Marks a paid handover delivered; company B is paid by the next run. */
    public function deliver($id)
    {
        $ok = preg_match(CompanyRoutes::ID, (string)$id) && CompanyRoutes::markDelivered(app(Firestore::class), $id, (string)optional(auth()->user())->email);
        return back()->with($ok ? 'cr_ok' : 'cr_error', trans($ok ? 'lang.cr_marked_delivered' : 'lang.cr_cannot_deliver'));
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
