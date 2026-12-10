<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\RealEstate;
use App\Helpers\RealEstateProject as P;
use Illuminate\Http\Request;

/**
 * Real Estate > Projects (RE6, client's answers 10 Dec, D18 / D19; user D33-D36; spec R12): every construction project the
 * agencies and owners follow in the Store panel, with its owner's acceptance, stages and progress, updates, budget and spending,
 * pre-sale units and reservations. Read-only, except hiding a project from spideli.com (reason) and showing it again.
 */
class RealEstateProjectController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $people = $agencies = $units = $spent = [];
        $error = null;
        try {
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query(P::PROJECTS, [], [], 3000) as $r) {
                $d = $r['data'] + ['id' => $r['id']];
                if (RealEstate::visible($d, $sectionId, $allowed)) {
                    $rows[] = $d;
                }
            }
            foreach ($db->query(P::UNITS, [], [], 10000) as $u) {
                $pid = (string)($u['data']['projectId'] ?? '');
                $st = in_array($u['data']['status'] ?? '', P::UNIT_STATUSES, true) ? $u['data']['status'] : 'available';
                $units[$pid][$st] = ($units[$pid][$st] ?? 0) + 1;
            }
            foreach ($db->query(P::EXPENSES, [], [], 20000) as $x) {
                $pid = (string)($x['data']['projectId'] ?? '');
                $spent[$pid] = ($spent[$pid] ?? 0) + (float)($x['data']['amount'] ?? 0);
            }
            [$people, $agencies] = self::people($db, $rows);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $status = in_array($request->query('status'), P::STATUSES, true) ? $request->query('status') : '';
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($p) use ($status) { return P::state($p) === $status; }));
        }
        $ts = function ($v) { return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0; };
        usort($rows, function ($a, $b) use ($ts) { return $ts($b['createdAt'] ?? null) <=> $ts($a['createdAt'] ?? null); });
        return view('realestate.projects.index', compact('rows', 'people', 'agencies', 'units', 'spent', 'status', 'error'));
    }

    public function show($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, (string)$id) ? $db->get(P::PROJECTS . '/' . $id) : null;
        if (!$doc || !RealEstate::visible($doc['data'], '', Regions::allowedIds())) {
            return redirect()->route('re.projects')->with('re_error', trans('lang.re_not_found'));
        }
        $p = $doc['data'] + ['id' => $id];
        $list = function ($coll) use ($db, $id) {
            $out = [];
            foreach ($db->query($coll, [['projectId', '==', $id]], [], 2000) as $r) {
                $out[] = $r['data'] + ['id' => $r['id']];
            }
            return $out;
        };
        $updates = $list(P::UPDATES);
        $expenses = $list(P::EXPENSES);
        $units = $list(P::UNITS);
        $reservations = $list(P::RESERVATIONS);
        $ts = function ($v) { return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0; };
        usort($updates, function ($a, $b) use ($ts) { return $ts($b['at'] ?? null) <=> $ts($a['at'] ?? null); });
        usort($expenses, function ($a, $b) { return strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? '')); });
        usort($units, function ($a, $b) { return strcmp((string)($a['title'] ?? ''), (string)($b['title'] ?? '')); });
        usort($reservations, function ($a, $b) use ($ts) { return $ts($b['createdAt'] ?? null) <=> $ts($a['createdAt'] ?? null); });
        [$spent, $left] = P::spending($p, $expenses);
        $clients = [];
        foreach ($reservations as $r) {
            if (preg_match(RealEstate::ID, (string)($r['clientId'] ?? ''))) {
                $clients[$r['clientId']] = true;
            }
        }
        [$people, $agencies] = self::people($db, [$p]);
        foreach ($clients ? $db->getMany(array_map(function ($u) { return 'users/' . $u; }, array_keys($clients))) : [] as $u) {
            if ($u) {
                $people[$u['id']] = $u['data'] + ['id' => $u['id']];
            }
        }
        $types = [];
        foreach ($db->query('re_property_types', [], [], 500) as $t) {
            $types[$t['id']] = RealEstate::typeName($t['data']);
        }
        return view('realestate.projects.show', compact('p', 'updates', 'expenses', 'units', 'reservations', 'spent', 'left', 'people', 'agencies', 'types'));
    }

    public function hide(Request $request, $id)
    {
        $hide = $request->input('action') !== 'show';
        $reason = trim((string)$request->input('reason'));
        if ($hide && $reason === '') {
            return redirect()->route('re.projects.show', $id)->with('re_error', trans('lang.re_reason_required'));
        }
        $ok = preg_match(RealEstate::ID, (string)$id) && P::hide(app(Firestore::class), $id, $hide, $reason, 'admin:' . (string)optional(auth()->user())->email);
        return redirect()->route('re.projects.show', $id)->with($ok ? 're_ok' : 're_error', trans($ok ? ($hide ? 'lang.re_prj_hidden_ok' : 'lang.re_prj_shown_ok') : 'lang.re_not_found'));
    }

    private static function people($db, array $rows)
    {
        $ids = $ag = [];
        foreach ($rows as $d) {
            if (preg_match(RealEstate::ID, (string)($d['ownerId'] ?? ''))) {
                $ids[$d['ownerId']] = true;
            }
            if (preg_match(RealEstate::ID, (string)($d['agencyId'] ?? ''))) {
                $ag[$d['agencyId']] = true;
            }
        }
        $people = $agencies = [];
        foreach ($ids ? $db->getMany(array_map(function ($x) { return 'users/' . $x; }, array_keys($ids))) : [] as $doc) {
            if ($doc) {
                $people[$doc['id']] = $doc['data'] + ['id' => $doc['id']];
            }
        }
        foreach ($ag ? $db->getMany(array_map(function ($x) { return 're_agencies/' . $x; }, array_keys($ag))) : [] as $doc) {
            if ($doc) {
                $agencies[$doc['id']] = $doc['data'] + ['id' => $doc['id']];
            }
        }
        return [$people, $agencies];
    }
}
