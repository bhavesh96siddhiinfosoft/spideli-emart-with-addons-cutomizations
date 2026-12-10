<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\RealEstate;
use App\Helpers\RealEstateRent as R;
use Illuminate\Http\Request;

/**
 * Real Estate > Leases (RE5, client's answers 10 Dec; user D21-D24): the leases the agencies and owners record in the Store
 * panel and the tenants accept on the website, with their monthly rents (due, late, declared paid outside, paid, and how a
 * rent paid through Spideli was split). The admin follows them, ends a lease (reason), and settles a rent a tenant declared
 * paid outside when the manager does not (D23). App\Helpers\RealEstateRent.
 */
class RealEstateLeaseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $people = $agencies = $unpaid = [];
        $error = null;
        try {
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query(R::LEASES, [], [], 3000) as $r) {
                $d = $r['data'] + ['id' => $r['id']];
                if (RealEstate::visible($d, $sectionId, $allowed)) {
                    $rows[] = $d;
                }
            }
            foreach (['late', 'declared'] as $st) {
                foreach ($db->query(R::RENTS, [['status', '==', $st]], [], 5000) as $r) {
                    $lid = (string)($r['data']['leaseId'] ?? '');
                    $unpaid[$lid][$st] = ($unpaid[$lid][$st] ?? 0) + 1;
                }
            }
            foreach ($db->query(R::RENTS, [['commissionStatus', '==', 'owed']], [], 5000) as $r) {   // D25: commission owed by the manager
                $lid = (string)($r['data']['leaseId'] ?? '');
                $unpaid[$lid]['owed'] = ($unpaid[$lid]['owed'] ?? 0) + 1;
            }
            [$people, $agencies] = self::people($db, $rows);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $status = in_array($request->query('status'), R::LEASE_STATUSES, true) ? $request->query('status') : '';
        $counts = array_count_values(array_map(function ($d) { return R::leaseState($d); }, $rows));
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($d) use ($status) { return R::leaseState($d) === $status; }));
        }
        if ($request->query('attention') === '1') {   // a late or declared rent
            $rows = array_values(array_filter($rows, function ($d) use ($unpaid) { return !empty($unpaid[$d['id']]); }));
        }
        usort($rows, function ($a, $b) { return self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null); });
        return view('realestate.leases.index', compact('rows', 'people', 'agencies', 'unpaid', 'status', 'counts', 'error'));
    }

    public function show($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, (string)$id) ? $db->get(R::LEASES . '/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('re.leases')->with('re_error', trans('lang.re_not_found'));
        }
        $l = $doc['data'] + ['id' => $id];
        $rents = [];
        foreach ($db->query(R::RENTS, [['leaseId', '==', $id]], [], 1000) as $r) {
            $rents[] = $r['data'] + ['id' => $r['id']];
        }
        usort($rents, function ($a, $b) { return strcmp((string)($b['period'] ?? ''), (string)($a['period'] ?? '')); });
        [$people, $agencies] = self::people($db, [$l]);
        $settings = RealEstate::settings($db, (string)($l['regionId'] ?? ''));
        return view('realestate.leases.show', compact('l', 'rents', 'people', 'agencies', 'settings'));
    }

    public function end(Request $request, $id)
    {
        $reason = trim((string)$request->input('reason'));
        if ($reason === '') {
            return redirect()->route('re.leases.show', $id)->with('re_error', trans('lang.re_reason_required'));
        }
        $ok = R::endLease(app(Firestore::class), $id, $reason, 'admin:' . (string)optional(auth()->user())->email);
        return redirect()->route('re.leases.show', $id)->with($ok ? 're_ok' : 're_error', trans($ok ? 'lang.re_lease_ended' : 'lang.re_lease_not_open'));
    }

    /** D23: confirm or reject a rent the tenant declared paid outside (when the manager does not). */
    public function settle(Request $request, $id, $rentId)
    {
        $confirm = $request->input('decision') === 'confirm';
        $reason = trim((string)$request->input('reason'));
        if (!$confirm && $reason === '') {
            return redirect()->route('re.leases.show', $id)->with('re_error', trans('lang.re_reason_required'));
        }
        $ok = preg_match(RealEstate::ID, (string)$rentId) && strpos((string)$rentId, (string)$id . '_') === 0
            && R::settleDeclared(app(Firestore::class), $rentId, $confirm, $reason, 'admin:' . (string)optional(auth()->user())->email);
        return redirect()->route('re.leases.show', $id)->with($ok ? 're_ok' : 're_error', trans($ok ? ($confirm ? 'lang.re_rent_confirmed' : 'lang.re_rent_rejected') : 'lang.re_rent_not_declared'));
    }

    /** D25: the commission owed by the manager on a rent paid outside is marked received. */
    public function commission($id, $rentId)
    {
        $ok = preg_match(RealEstate::ID, (string)$rentId) && strpos((string)$rentId, (string)$id . '_') === 0
            && R::receiveCommission(app(Firestore::class), $rentId, 'admin:' . (string)optional(auth()->user())->email);
        return redirect()->route('re.leases.show', $id)->with($ok ? 're_ok' : 're_error', trans($ok ? 'lang.re_rent_commission_received' : 'lang.re_rent_commission_not_owed'));
    }

    /** [users by id (owners, tenants), agencies by id] of the leases. */
    private static function people($db, array $rows)
    {
        $ids = $ag = [];
        foreach ($rows as $d) {
            foreach (['ownerId', 'tenantId'] as $f) {
                if (preg_match(RealEstate::ID, (string)($d[$f] ?? ''))) {
                    $ids[$d[$f]] = true;
                }
            }
            if (preg_match(RealEstate::ID, (string)($d['agencyId'] ?? ''))) {
                $ag[$d['agencyId']] = true;
            }
        }
        $people = $agencies = [];
        foreach ($db->getMany(array_map(function ($x) { return 'users/' . $x; }, array_keys($ids))) as $doc) {
            if ($doc) {
                $people[$doc['id']] = $doc['data'] + ['id' => $doc['id']];
            }
        }
        foreach ($db->getMany(array_map(function ($x) { return 're_agencies/' . $x; }, array_keys($ag))) as $doc) {
            if ($doc) {
                $agencies[$doc['id']] = $doc['data'] + ['id' => $doc['id']];
            }
        }
        return [$people, $agencies];
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
