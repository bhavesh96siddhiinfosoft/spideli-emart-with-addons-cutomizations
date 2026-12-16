<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Value;
use App\Helpers\Commodities as C;
use Illuminate\Http\Request;

/**
 * Commodities > Categories and Products (client's answer 3, 16 Dec: the admin's list of raw materials in categories, each with
 * the units it can be sold in). Each on its own page and menu (user, 16 Dec), in the panel's list frame: the categories (name,
 * order, active) and the products (name, category, units, active). A category with products cannot be deleted.
 */
class CommodityProductController extends Controller
{
    const KINDS = ['categories' => C::CATEGORIES, 'products' => C::PRODUCTS];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public static function lists($db)
    {
        $cats = $prods = [];
        foreach ($db->query(C::CATEGORIES, [], [], 1000) as $r) {
            $cats[$r['id']] = ['name' => trim((string)($r['data']['name'] ?? '')), 'order' => (int)($r['data']['order'] ?? 0), 'active' => ($r['data']['active'] ?? true) !== false];
        }
        uasort($cats, function ($a, $b) { return [$a['order'], mb_strtolower($a['name'])] <=> [$b['order'], mb_strtolower($b['name'])]; });
        foreach ($db->query(C::PRODUCTS, [], [], 5000) as $r) {
            $prods[$r['id']] = ['name' => trim((string)($r['data']['name'] ?? '')), 'categoryId' => (string)($r['data']['categoryId'] ?? ''),
                'units' => array_values(array_filter((array)($r['data']['units'] ?? []), 'is_string')), 'active' => ($r['data']['active'] ?? true) !== false];
        }
        uasort($prods, function ($a, $b) use ($cats) {
            return [mb_strtolower($cats[$a['categoryId']]['name'] ?? ''), mb_strtolower($a['name'])] <=> [mb_strtolower($cats[$b['categoryId']]['name'] ?? ''), mb_strtolower($b['name'])];
        });
        return [$cats, $prods];
    }

    /** The list of one kind (route defaults: com.products = products, com.categories = categories). */
    public function index($kind = 'products')
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        $error = null;
        try {
            [$cats, $prods] = self::lists(app(Firestore::class));
        } catch (\Throwable $e) {
            report($e);
            [$cats, $prods, $error] = [[], [], trans('lang.com_read_error')];
        }
        return view('commodities.products.index', ['kind' => $kind, 'list' => $kind === 'categories' ? $cats : $prods, 'cats' => $cats, 'error' => $error]);
    }

    private static function back($kind)
    {
        return route($kind === 'categories' ? 'com.categories' : 'com.products');
    }

    public function form($kind, $id = null)
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        $db = app(Firestore::class);
        [$cats, $prods] = self::lists($db);
        $row = $id === null ? ['name' => '', 'order' => 0, 'active' => true, 'categoryId' => '', 'units' => []] : (($kind === 'categories' ? $cats : $prods)[$id] ?? null);
        if ($row === null) {
            return redirect(self::back($kind))->with('com_error', trans('lang.com_not_found'));
        }
        return view('commodities.products.form', compact('kind', 'id', 'row', 'cats'));
    }

    public function save(Request $request, $kind, $id = null)
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        $db = app(Firestore::class);
        [$cats, $prods] = self::lists($db);
        $list = $kind === 'categories' ? $cats : $prods;
        if ($id !== null && !isset($list[$id])) {
            return redirect(self::back($kind))->with('com_error', trans('lang.com_not_found'));
        }
        $e = [];
        $name = mb_substr(trim((string)$request->input('name', '')), 0, 80);
        if ($name === '') {
            $e[] = trans('lang.com_err_name');
        }
        foreach ($list as $oid => $o) {
            if ($oid !== $id && mb_strtolower($o['name']) === mb_strtolower($name)) {
                $e[] = trans('lang.com_err_same');
                break;
            }
        }
        $data = ['name' => $name, 'active' => $request->boolean('active'), 'updatedAt' => Value::serverTimestamp()];
        if ($kind === 'categories') {
            $data['order'] = max(0, min(999, (int)$request->input('order', 0)));
        } else {
            $cid = (string)$request->input('categoryId', '');
            if (!isset($cats[$cid]) || !$cats[$cid]['active']) {   // only an active category (user, 16 Dec)
                $e[] = trans('lang.com_err_category');
            }
            // the units: the form's tags (units[]), or one text with commas / lines (tonnes, kg, bags of 50 kg, litres...)
            $raw = $request->input('units', '');
            $raw = is_array($raw) ? implode(',', array_filter($raw, 'is_string')) : (string)$raw;
            $units = array_values(array_unique(array_filter(array_map(function ($u) { return mb_substr(trim($u), 0, 30); },
                preg_split('/[\r\n,;]+/', $raw)), 'strlen')));
            if (!$units || count($units) > 12) {
                $e[] = trans('lang.com_err_units');
            }
            $data += ['categoryId' => $cid, 'units' => $units];
        }
        if ($e) {
            return back()->withInput()->with('com_errors', array_values(array_unique($e)));
        }
        if ($id === null) {
            $id = ($kind === 'categories' ? 'cmc_' : 'cmp_') . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(6));
            $db->batch([$db->write('create', self::KINDS[$kind] . '/' . $id, ['id' => $id, 'createdAt' => Value::serverTimestamp()] + $data)]);
            $off = 0;
        } else {
            $off = $kind === 'categories' && !$data['active'] ? self::productsOff($db, $id, $prods) : 0;
            $db->batch(array_merge([$db->write('update', self::KINDS[$kind] . '/' . $id, $data)], $off ? $off[1] : []));
            $off = $off ? $off[0] : 0;
        }
        return redirect(self::back($kind))->with('com_ok', trans('lang.com_saved') . ($off ? ' ' . trans('lang.com_products_disabled', ['n' => $off]) : ''));
    }

    /**
     * A category switched off switches off its active products (user, 16 Dec). [count, writes] or 0. Switching it on again
     * leaves the products as they are: the admin switches each one on.
     */
    private static function productsOff($db, $catId, array $prods)
    {
        $writes = [];
        foreach ($prods as $pid => $p) {
            if ($p['categoryId'] === (string)$catId && $p['active']) {
                $writes[] = $db->write('update', C::PRODUCTS . '/' . $pid, ['active' => false, 'updatedAt' => Value::serverTimestamp()]);
            }
        }
        return $writes ? [count($writes), $writes] : 0;
    }

    public function toggle(Request $request, $kind, $id)
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        $db = app(Firestore::class);
        $doc = preg_match(C::ID, (string)$id) ? $db->get(self::KINDS[$kind] . '/' . $id) : null;
        if (!$doc) {
            return response()->json(['ok' => false], 404);
        }
        $on = $request->boolean('active');
        [$cats, $prods] = self::lists($db);
        if ($kind === 'products' && $on && !($cats[$doc['data']['categoryId'] ?? '']['active'] ?? false)) {   // its category is off
            return response()->json(['ok' => false, 'message' => trans('lang.com_err_category_off')], 422);
        }
        $off = $kind === 'categories' && !$on ? self::productsOff($db, $id, $prods) : 0;
        $db->batch(array_merge([$db->write('update', self::KINDS[$kind] . '/' . $id, ['active' => $on, 'updatedAt' => Value::serverTimestamp()])], $off ? $off[1] : []));
        return response()->json(['ok' => true, 'active' => $on, 'productsOff' => $off ? $off[0] : 0,
            'message' => $off ? trans('lang.com_products_disabled', ['n' => $off[0]]) : '']);
    }

    /** Deletes one (route id) or the ticked ones (ids[]); a category that still has products is kept. */
    public function destroy(Request $request, $kind, $id = null)
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        $db = app(Firestore::class);
        [$cats, $prods] = self::lists($db);
        $list = $kind === 'categories' ? $cats : $prods;
        $ids = $id !== null ? [(string)$id] : array_values(array_unique(array_filter((array)$request->input('ids', []), 'is_string')));
        $writes = [];
        $kept = 0;
        foreach ($ids as $x) {
            if (!preg_match(C::ID, $x) || !isset($list[$x])) {
                continue;
            }
            if ($kind === 'categories' && array_filter($prods, function ($p) use ($x) { return $p['categoryId'] === $x; })) {
                $kept++;
                continue;
            }
            $writes[] = $db->write('delete', self::KINDS[$kind] . '/' . $x, []);
        }
        if ($writes) {
            $db->batch($writes);
        }
        $r = redirect(self::back($kind));
        if (!$writes && !$kept) {
            return $r->with('com_error', $id !== null ? trans('lang.com_not_found') : trans('lang.com_select_first'));
        }
        if ($kept) {
            $r = $r->with('com_error', trans('lang.com_err_category_used_n', ['n' => $kept]));
        }
        return $writes ? $r->with('com_ok', trans('lang.com_deleted_n', ['n' => count($writes)])) : $r;
    }
}
