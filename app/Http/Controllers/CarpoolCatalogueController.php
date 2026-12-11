<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Value;
use App\Helpers\Carpool;
use App\Helpers\CarpoolCatalogue as CC;
use Illuminate\Http\Request;

/**
 * Carpool > Vehicle Type / Vehicle Brand / Vehicle Model (user, 11 Dec, D30): Carpool's own lists, as Poolmate's admin (its
 * vehicle_type with the price per km, vehicle_brand, vehicle_model), in the panel's list frame (the Vehicle Make page: icon,
 * title, count, card, DataTable, status switch, delete all). First setup: copy today's lists (the Carpool section's vehicle
 * types, Car Make, Car Model). The other sections keep their own Vehicle Type / Make / Model screens.
 */
class CarpoolCatalogueController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function kind($kind)
    {
        abort_unless(isset(CC::KINDS[$kind]), 404);
        return CC::KINDS[$kind];
    }

    public function index($kind)
    {
        $k = $this->kind($kind);
        $db = app(Firestore::class);
        $rows = $brands = [];
        $error = null;
        try {
            $rows = CC::all($db, $kind);
            if ($kind === 'models') {
                $brands = CC::all($db, 'brands');
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        return view('carpool.catalogue.index', compact('kind', 'k', 'rows', 'brands', 'error'));
    }

    public function create($kind)
    {
        $k = $this->kind($kind);
        return $this->form($kind, $k, null, CC::clean($kind, ['active' => true]));
    }

    public function edit($kind, $id)
    {
        $k = $this->kind($kind);
        $doc = preg_match(Carpool::ID, (string)$id) ? app(Firestore::class)->get($k['collection'] . '/' . $id) : null;
        if (!$doc) {
            return redirect()->route($k['route'])->with('cp_error', trans('lang.cp_not_found'));
        }
        return $this->form($kind, $k, $id, CC::clean($kind, $doc['data']));
    }

    protected function form($kind, array $k, $id, array $row)
    {
        $brands = $kind === 'models' ? CC::all(app(Firestore::class), 'brands') : [];
        return view('carpool.catalogue.form', compact('kind', 'k', 'id', 'row', 'brands'));
    }

    public function store(Request $request, $kind)
    {
        $this->kind($kind);
        return $this->save($request, $kind, null);
    }

    public function update(Request $request, $kind, $id)
    {
        $this->kind($kind);
        return $this->save($request, $kind, $id);
    }

    protected function save(Request $request, $kind, $id)
    {
        $k = CC::KINDS[$kind];
        $db = app(Firestore::class);
        if ($id !== null && (!preg_match(Carpool::ID, (string)$id) || !$db->get($k['collection'] . '/' . $id))) {
            return redirect()->route($k['route'])->with('cp_error', trans('lang.cp_not_found'));
        }
        $e = [];
        $name = mb_substr(trim((string)$request->input('name', '')), 0, 60);
        if ($name === '') {
            $e[] = trans('lang.cp_cat_err_name');
        }
        foreach (CC::all($db, $kind) as $oid => $o) {   // one of each name (a model: per brand)
            if ($oid !== $id && mb_strtolower($o['name']) === mb_strtolower($name) && ($kind !== 'models' || $o['brandId'] === (string)$request->input('brandId'))) {
                $e[] = trans('lang.cp_cat_err_same');
                break;
            }
        }
        $data = ['name' => $name, 'active' => $request->boolean('active'), 'updatedAt' => Value::serverTimestamp()];
        if ($kind === 'types') {
            $p = $request->input('pricePerKm');
            if (!is_numeric($p) || $p < 0 || $p > 1000000) {
                $e[] = trans('lang.cp_cat_err_price');
            } else {
                $data['pricePerKm'] = round((float)$p, 2);
            }
            $data['order'] = max(0, min(999, (int)$request->input('order', 0)));
        }
        if ($kind === 'models') {
            $bid = (string)$request->input('brandId', '');
            $brand = preg_match(Carpool::ID, $bid) ? $db->get(CC::KINDS['brands']['collection'] . '/' . $bid) : null;
            if (!$brand) {
                $e[] = trans('lang.cp_cat_err_brand');
            } else {
                $data['brandId'] = $bid;
                $data['brandName'] = (string)($brand['data']['name'] ?? '');
            }
        }
        if ($e) {
            return back()->withInput()->with('cp_errors', array_values(array_unique($e)));
        }
        $writes = [];
        if ($id === null) {
            $id = CC::newId($kind);
            $writes[] = $db->write('create', $k['collection'] . '/' . $id, ['id' => $id, 'createdAt' => Value::serverTimestamp()] + $data);
        } else {
            $writes[] = $db->write('update', $k['collection'] . '/' . $id, $data);
            if ($kind === 'brands') {   // the models keep the brand's name for the lists
                foreach (CC::all($db, 'models') as $mid => $m) {
                    if ($m['brandId'] === $id && $m['brandName'] !== $name) {
                        $writes[] = $db->write('update', CC::KINDS['models']['collection'] . '/' . $mid, ['brandName' => $name, 'updatedAt' => Value::serverTimestamp()]);
                    }
                }
            }
        }
        $db->batch($writes);
        return redirect()->route($k['route'])->with('cp_ok', trans('lang.cp_cat_saved'));
    }

    /** The status switch (no reload): active / not offered. */
    public function toggle(Request $request, $kind, $id)
    {
        $k = $this->kind($kind);
        $db = app(Firestore::class);
        if (!preg_match(Carpool::ID, (string)$id) || !$db->get($k['collection'] . '/' . $id)) {
            return response()->json(['ok' => false, 'message' => trans('lang.cp_not_found')], 404);
        }
        $on = $request->boolean('active');
        $db->batch([$db->write('update', $k['collection'] . '/' . $id, ['active' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'active' => $on]);
    }

    /** Delete one, or the ticked ones (ids[]). A brand with models is kept (delete its models first). */
    public function destroy(Request $request, $kind, $id = null)
    {
        $k = $this->kind($kind);
        $db = app(Firestore::class);
        $ids = $id !== null ? [(string)$id] : array_values(array_unique(array_filter((array)$request->input('ids', []), function ($x) { return is_string($x) && preg_match(Carpool::ID, $x); })));
        $models = $kind === 'brands' ? CC::all($db, 'models') : [];
        $writes = [];
        $kept = 0;
        foreach ($ids as $x) {
            if (!preg_match(Carpool::ID, $x) || !$db->get($k['collection'] . '/' . $x)) {
                continue;
            }
            if ($kind === 'brands' && array_filter($models, function ($m) use ($x) { return $m['brandId'] === $x; })) {
                $kept++;
                continue;
            }
            $writes[] = $db->write('delete', $k['collection'] . '/' . $x, []);
        }
        if ($writes) {
            $db->batch($writes);
        }
        $r = redirect()->route($k['route']);
        if ($kept) {
            $r = $r->with('cp_error', trans('lang.cp_cat_brand_has_models', ['n' => $kept]));
        }
        return $writes ? $r->with('cp_ok', trans('lang.cp_cat_deleted_n', ['n' => count($writes)])) : ($kept ? $r : $r->with('cp_error', trans('lang.select_delete_alert')));
    }

    /**
     * First setup (an empty list): copy today's shared lists. Types: the Carpool section(s)' vehicle_type (their price per km).
     * Brands: Car Make. Models: Car Model whose make is (by name) one of the carpool brands.
     */
    public function copy($kind)
    {
        $k = $this->kind($kind);
        $db = app(Firestore::class);
        $have = array_map(function ($x) { return mb_strtolower($x['name']); }, CC::all($db, $kind));
        $writes = [];
        $now = Value::serverTimestamp();
        $add = function (array $data) use (&$writes, $db, $k, $kind, $now) {
            $id = CC::newId($kind) . count($writes);
            $writes[] = $db->write('create', $k['collection'] . '/' . $id, ['id' => $id, 'createdAt' => $now, 'updatedAt' => $now] + $data);
        };
        if ($kind === 'types') {
            $n = 0;
            foreach (array_keys(Carpool::sections($db)) as $sid) {
                foreach ($db->query('vehicle_type', [['sectionId', '==', $sid]], [], 200) as $r) {
                    $name = trim((string)($r['data']['name'] ?? ''));
                    if ($name !== '' && !in_array(mb_strtolower($name), $have, true)) {
                        $have[] = mb_strtolower($name);
                        $add(['name' => $name, 'pricePerKm' => is_numeric($r['data']['delivery_charges_per_km'] ?? null) ? (float)$r['data']['delivery_charges_per_km'] : 0.0,
                            'active' => ($r['data']['isActive'] ?? true) !== false, 'order' => ++$n]);
                    }
                }
            }
        } elseif ($kind === 'brands') {
            foreach ($db->query('car_make', [], [], 2000) as $r) {
                $name = trim((string)($r['data']['name'] ?? ''));
                if ($name !== '' && !in_array(mb_strtolower($name), $have, true)) {
                    $have[] = mb_strtolower($name);
                    $add(['name' => $name, 'active' => ($r['data']['isActive'] ?? true) !== false]);
                }
            }
        } else {
            $brands = [];
            foreach (CC::all($db, 'brands') as $bid => $b) {
                $brands[mb_strtolower($b['name'])] = [$bid, $b['name']];
            }
            if (!$brands) {
                return redirect()->route($k['route'])->with('cp_error', trans('lang.cp_cat_brands_first'));
            }
            $makes = [];
            foreach ($db->query('car_make', [], [], 2000) as $r) {
                $makes[$r['id']] = mb_strtolower(trim((string)($r['data']['name'] ?? '')));
            }
            $haveM = array_map(function ($m) { return $m['brandId'] . '|' . mb_strtolower($m['name']); }, CC::all($db, 'models'));
            foreach ($db->query('car_model', [], [], 5000) as $r) {
                $name = trim((string)($r['data']['name'] ?? ''));
                $mk = $makes[(string)($r['data']['car_make_id'] ?? '')] ?? mb_strtolower(trim((string)($r['data']['car_make_name'] ?? '')));
                if ($name === '' || !isset($brands[$mk])) {
                    continue;
                }
                [$bid, $bname] = $brands[$mk];
                if (in_array($bid . '|' . mb_strtolower($name), $haveM, true)) {
                    continue;
                }
                $haveM[] = $bid . '|' . mb_strtolower($name);
                $add(['name' => $name, 'brandId' => $bid, 'brandName' => $bname, 'active' => ($r['data']['isActive'] ?? true) !== false]);
            }
        }
        if (!$writes) {
            return redirect()->route($k['route'])->with('cp_error', trans('lang.cp_cat_nothing_to_copy'));
        }
        foreach (array_chunk($writes, 400) as $chunk) {
            $db->batch($chunk);
        }
        return redirect()->route($k['route'])->with('cp_ok', trans('lang.cp_cat_copied', ['n' => count($writes)]));
    }
}
