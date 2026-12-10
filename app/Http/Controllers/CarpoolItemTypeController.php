<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Value;
use App\Helpers\Carpool;
use Illuminate\Http\Request;

/**
 * Carpool > Parcel item types (user, 10 Dec): the kinds of item travellers carry on their rides (Documents, Phone,
 * Suitcase...), created by the admin with a Font Awesome icon, a unit (per kg / per item / per bag of N kg), active or
 * not, an order, and the min / max price per unit for each region of the Carpool section(s) (empty = no limit).
 * carpool_item_types/{id}. Moved out of the Carpool section's form, which keeps parcels on / off, max weight, commission.
 */
class CarpoolItemTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $db = app(Firestore::class);
        $types = $regions = [];
        $error = null;
        try {
            $types = Carpool::itemTypes($db);
            $regions = Carpool::carpoolRegions($db);
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.cp_read_error');
        }
        return view('carpool.item_types.index', compact('types', 'regions', 'error'));
    }

    public function create()
    {
        return $this->form(null, ['title' => '', 'icon' => 'fa-cube', 'unit' => 'kg', 'bagKg' => null, 'maxWeightKg' => Carpool::ITEM_MAX_KG, 'publish' => true, 'order' => 0, 'priceLimits' => []]);
    }

    public function edit($id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(Carpool::ID, (string)$id) ? $db->get(Carpool::ITEM_TYPES . '/' . $id) : null;
        if (!$doc) {
            return redirect()->route('cp.items')->with('cp_error', trans('lang.cp_not_found'));
        }
        return $this->form($id, Carpool::cleanItemType($doc['data']));
    }

    protected function form($id, array $type)
    {
        $regions = [];
        try {
            $regions = Carpool::carpoolRegions(app(Firestore::class));
        } catch (\Throwable $e) {
            report($e);
        }
        return view('carpool.item_types.form', compact('id', 'type', 'regions'));
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function update(Request $request, $id)
    {
        if (!preg_match(Carpool::ID, (string)$id)) {
            return redirect()->route('cp.items')->with('cp_error', trans('lang.cp_not_found'));
        }
        return $this->save($request, $id);
    }

    /** Checks the form; the price limits only for the Carpool regions (others the item had are kept as they were). */
    protected function save(Request $request, $id)
    {
        $db = app(Firestore::class);
        $e = [];
        $title = mb_substr(trim((string)$request->input('title')), 0, 60);
        if ($title === '') {
            $e[] = trans('lang.cp_item_err_title');
        }
        $icon = (string)$request->input('icon');
        if (!in_array($icon, Carpool::ICONS, true)) {
            $e[] = trans('lang.cp_item_err_icon');
        }
        $unit = (string)$request->input('unit');
        if (!in_array($unit, Carpool::PARCEL_UNITS, true)) {
            $e[] = trans('lang.cp_item_err_unit');
        }
        $bag = $request->input('bagKg');
        $bagKg = null;
        if ($unit === 'bag') {
            if (!is_numeric($bag) || $bag < 1 || $bag > 100) {
                $e[] = trans('lang.cp_item_err_bag');
            } else {
                $bagKg = round((float)$bag, 1);
            }
        }
        $max = $request->input('maxWeightKg');
        $maxKg = null;
        if ($unit === 'kg') {   // the maximum weight per parcel, per kg types only (moved from the section, user 10 Dec)
            if (!is_numeric($max) || $max < 0.5 || $max > 500) {
                $e[] = trans('lang.cp_item_err_max');
            } else {
                $maxKg = round((float)$max, 1);
            }
        }
        $order = $request->input('order', 0);
        $order = is_numeric($order) ? max(0, min(999, (int)$order)) : 0;
        $old = $id !== null ? $db->get(Carpool::ITEM_TYPES . '/' . $id) : null;
        if ($id !== null && !$old) {
            return redirect()->route('cp.items')->with('cp_error', trans('lang.cp_not_found'));
        }
        $limits = $old ? Carpool::cleanItemType($old['data'])['priceLimits'] : [];
        $regions = Carpool::carpoolRegions($db);
        $in = (array)$request->input('limits', []);
        foreach ($regions as $rid => $rg) {
            $l = is_array($in[$rid] ?? null) ? $in[$rid] : [];
            $min = trim((string)($l['min'] ?? ''));
            $max = trim((string)($l['max'] ?? ''));
            $a = $min === '' ? null : (is_numeric($min) && $min >= 0 ? $min + 0 : false);
            $b = $max === '' ? null : (is_numeric($max) && $max >= 0 ? $max + 0 : false);
            if ($a === false || $b === false || ($a !== null && $b !== null && $a > $b)) {
                $e[] = trans('lang.cp_item_err_limits', ['region' => $rg['name'] ?? $rid]);
                continue;
            }
            if ($a === null && $b === null) {
                unset($limits[$rid]);
            } else {
                $limits[$rid] = ['min' => $a, 'max' => $b];
            }
        }
        if ($e) {
            return back()->withInput()->with('cp_errors', array_values(array_unique($e)));
        }
        $data = ['title' => $title, 'icon' => $icon, 'unit' => $unit, 'bagKg' => $bagKg, 'maxWeightKg' => $maxKg, 'publish' => $request->boolean('publish'), 'order' => $order,
            'priceLimits' => Value::map($limits), 'updatedAt' => Value::serverTimestamp()];
        if ($id === null) {
            $id = 'cpit_' . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(6));
            $db->batch([$db->write('create', Carpool::ITEM_TYPES . '/' . $id, ['id' => $id, 'createdAt' => Value::serverTimestamp()] + $data)]);
        } else {
            $db->batch([$db->write('update', Carpool::ITEM_TYPES . '/' . $id, $data)]);
        }
        return redirect()->route('cp.items')->with('cp_ok', trans('lang.cp_item_saved'));
    }

    /**
     * Active ↔ not offered (travellers can no longer choose it; parcels already booked keep their item type). The list's
     * switch (user, 10 Dec) sends the wanted state (publish=1/0) and gets JSON back; without it, the state is flipped.
     */
    public function toggle(Request $request, $id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(Carpool::ID, (string)$id) ? $db->get(Carpool::ITEM_TYPES . '/' . $id) : null;
        if (!$doc) {
            return $request->expectsJson() ? response()->json(['ok' => false, 'message' => trans('lang.cp_not_found')], 404)
                : redirect()->route('cp.items')->with('cp_error', trans('lang.cp_not_found'));
        }
        $publish = $request->has('publish') ? $request->boolean('publish') : !Carpool::cleanItemType($doc['data'])['publish'];
        $db->batch([$db->write('update', Carpool::ITEM_TYPES . '/' . $id, ['publish' => $publish, 'updatedAt' => Value::serverTimestamp()])]);
        return $request->expectsJson() ? response()->json(['ok' => true, 'publish' => $publish])
            : redirect()->route('cp.items')->with('cp_ok', trans('lang.cp_item_saved'));
    }

    /** The list's "delete all" (user, 10 Dec): deletes the ticked item types (ids[]) in one write. */
    public function destroyMany(Request $request)
    {
        $db = app(Firestore::class);
        $ids = array_values(array_unique(array_filter((array)$request->input('ids', []), function ($x) { return is_string($x) && preg_match(Carpool::ID, $x); })));
        $found = $ids ? $db->getMany(array_map(function ($id) { return Carpool::ITEM_TYPES . '/' . $id; }, $ids)) : [];
        $writes = [];
        foreach ($ids as $id) {
            if (!empty($found[Carpool::ITEM_TYPES . '/' . $id])) {
                $writes[] = $db->write('delete', Carpool::ITEM_TYPES . '/' . $id, []);
            }
        }
        if (!$writes) {
            return redirect()->route('cp.items')->with('cp_error', trans('lang.select_delete_alert'));
        }
        $db->batch($writes);
        return redirect()->route('cp.items')->with('cp_ok', trans('lang.cp_item_deleted_n', ['n' => count($writes)]));
    }

    /** Deletes an item type: rides offering it no longer show it; booked parcels keep its name. */
    public function destroy($id)
    {
        $db = app(Firestore::class);
        if (!preg_match(Carpool::ID, (string)$id) || !$db->get(Carpool::ITEM_TYPES . '/' . $id)) {
            return redirect()->route('cp.items')->with('cp_error', trans('lang.cp_not_found'));
        }
        $db->batch([$db->write('delete', Carpool::ITEM_TYPES . '/' . $id, [])]);
        return redirect()->route('cp.items')->with('cp_ok', trans('lang.cp_item_deleted'));
    }

    /** First setup: one per-kg item type for each published Parcel Category not already in the list (same name). */
    public function copyCategories()
    {
        $db = app(Firestore::class);
        $have = array_map(function ($t) { return mb_strtolower($t['title']); }, Carpool::itemTypes($db));
        $writes = [];
        $n = 0;
        foreach ($db->query('parcel_categories', [['publish', '==', true]], [], 300) as $c) {
            $title = mb_substr(trim((string)($c['data']['title'] ?? '')), 0, 60);
            if ($title === '' || in_array(mb_strtolower($title), $have, true)) {
                continue;
            }
            $have[] = mb_strtolower($title);
            $id = 'cpit_' . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(6));
            $writes[] = $db->write('create', Carpool::ITEM_TYPES . '/' . $id, ['id' => $id, 'title' => $title, 'icon' => self::guessIcon($title), 'unit' => 'kg',
                'bagKg' => null, 'maxWeightKg' => Carpool::ITEM_MAX_KG, 'publish' => true, 'order' => ++$n, 'priceLimits' => Value::map([]), 'createdAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp()]);
        }
        $db->batch($writes);
        return redirect()->route('cp.items')->with('cp_ok', trans('lang.cp_item_copied', ['n' => count($writes)]));
    }

    /** An icon for a name (English or French words); the admin can change it. */
    public static function guessIcon($title)
    {
        $t = mb_strtolower($title);
        $map = ['document' => 'fa-file-text', 'paper' => 'fa-file-text', 'letter' => 'fa-envelope', 'lettre' => 'fa-envelope', 'book' => 'fa-book', 'livre' => 'fa-book',
            'phone' => 'fa-mobile', 'téléphone' => 'fa-mobile', 'laptop' => 'fa-laptop', 'ordinateur' => 'fa-laptop', 'electronic' => 'fa-plug', 'électronique' => 'fa-plug',
            'appliance' => 'fa-plug', 'électroménager' => 'fa-plug', 'furniture' => 'fa-bed', 'meuble' => 'fa-bed', 'gift' => 'fa-gift', 'cadeau' => 'fa-gift',
            'jewel' => 'fa-diamond', 'bijou' => 'fa-diamond', 'medic' => 'fa-medkit', 'médic' => 'fa-medkit', 'food' => 'fa-cutlery', 'nourriture' => 'fa-cutlery',
            'cloth' => 'fa-shirtsinbulk', 'vêtement' => 'fa-shirtsinbulk', 'suitcase' => 'fa-suitcase', 'valise' => 'fa-suitcase', 'bag' => 'fa-shopping-bag',
            'sac' => 'fa-shopping-bag', 'logistic' => 'fa-truck', 'freight' => 'fa-truck', 'fret' => 'fa-truck'];
        foreach ($map as $word => $icon) {
            if (mb_strpos($t, $word) !== false) {
                return $icon;
            }
        }
        return 'fa-cube';
    }
}
