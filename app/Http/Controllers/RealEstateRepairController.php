<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\RealEstate;
use App\Helpers\RealEstateRepair as RR;
use Illuminate\Http\Request;

/**
 * Real Estate > Repairs and complaints (RE5 repairs, client's answers 10 Dec, D15; user D26-D29; spec R11), read-only:
 * the tenants' reports (repair / complaint, urgency, status, the thread), the open ones older than the region's
 * ticketOverdueDays in red; the repairs the agencies and owners record (cost, invoice, who paid, the owner's approval, what
 * was taken from which rents). The tenants write on the website / app, the agencies and owners in the Store panel.
 */
class RealEstateRepairController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $tab = $request->query('tab') === 'repairs' ? 'repairs' : 'tickets';
        $tickets = $repairs = $people = $agencies = $settings = [];
        $error = null;
        try {
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query(RR::TICKETS, [], [], 3000) as $r) {
                $d = $r['data'] + ['id' => $r['id']];
                if (RealEstate::visible($d, $sectionId, $allowed)) {
                    $tickets[] = $d;
                }
            }
            foreach ($db->query(RR::REPAIRS, [], [], 3000) as $r) {
                $d = $r['data'] + ['id' => $r['id']];
                if (RealEstate::visible($d, $sectionId, $allowed)) {
                    $repairs[] = $d;
                }
            }
            [$people, $agencies] = self::people($db, array_merge($tickets, $repairs));
            foreach (array_unique(array_map(function ($d) { return (string)($d['regionId'] ?? ''); }, $tickets)) as $rid) {
                $settings[$rid] = RealEstate::settings($db, $rid);
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $status = (string)$request->query('status', '');
        $overdue = [];
        foreach ($tickets as $t) {
            $overdue[$t['id']] = RR::overdue($t, $settings[(string)($t['regionId'] ?? '')]['ticketOverdueDays'] ?? 7);
        }
        $tCounts = array_count_values(array_map(function ($t) { return RR::ticketState($t); }, $tickets));
        $rCounts = array_count_values(array_map(function ($r) { return RR::repairState($r); }, $repairs));
        if ($tab === 'tickets' && in_array($status, RR::TICKET_STATUSES, true)) {
            $tickets = array_values(array_filter($tickets, function ($t) use ($status) { return RR::ticketState($t) === $status; }));
        }
        if ($tab === 'repairs' && in_array($status, RR::REPAIR_STATUSES, true)) {
            $repairs = array_values(array_filter($repairs, function ($r) use ($status) { return RR::repairState($r) === $status; }));
        }
        $ts = function ($v) { return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0; };
        usort($tickets, function ($a, $b) use ($overdue, $ts) {
            $oa = (int)in_array(RR::ticketState($a), RR::TICKET_OPEN, true);
            $ob = (int)in_array(RR::ticketState($b), RR::TICKET_OPEN, true);
            return $ob <=> $oa ?: ((int)$overdue[$b['id']] <=> (int)$overdue[$a['id']]) ?: $ts($b['createdAt'] ?? null) <=> $ts($a['createdAt'] ?? null);
        });
        usort($repairs, function ($a, $b) use ($ts) { return $ts($b['createdAt'] ?? null) <=> $ts($a['createdAt'] ?? null); });
        return view('realestate.repairs.index', compact('tab', 'tickets', 'repairs', 'people', 'agencies', 'overdue', 'status', 'tCounts', 'rCounts', 'error'));
    }

    public function ticket($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, (string)$id) ? $db->get(RR::TICKETS . '/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('re.repairs')->with('re_error', trans('lang.re_not_found'));
        }
        $t = $doc['data'] + ['id' => $id];
        [$people, $agencies] = self::people($db, [$t]);
        $overdue = RR::overdue($t, RealEstate::settings($db, (string)($t['regionId'] ?? ''))['ticketOverdueDays']);
        return view('realestate.repairs.ticket', compact('t', 'people', 'agencies', 'overdue'));
    }

    public function repair($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, (string)$id) ? $db->get(RR::REPAIRS . '/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('re.repairs', ['tab' => 'repairs'])->with('re_error', trans('lang.re_not_found'));
        }
        $r = $doc['data'] + ['id' => $id];
        [$people, $agencies] = self::people($db, [$r]);
        return view('realestate.repairs.show', compact('r', 'people', 'agencies'));
    }

    /** [users by id (owners, tenants), agencies by id]. */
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
}
