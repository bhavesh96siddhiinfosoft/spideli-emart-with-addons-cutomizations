<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Value;
use App\Helpers\RealEstate;
use Illuminate\Http\Request;

/**
 * Real Estate (RE2) > Property types: re_property_types/{id} {id, key, names {en, fr, ar}, kind: land|building, photo,
 * order, isActive, createdAt, updatedAt}. Shared by every Real Estate section. A type a property uses cannot be
 * deleted, only switched off.
 */
class RealEstateTypeController extends Controller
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
        $used = [];
        try {
            $rows = array_map(function ($r) { return $r['data'] + ['id' => $r['id']]; }, $db->query('re_property_types'));
            foreach ($db->query('re_properties') as $p) {
                $t = (string)($p['data']['typeId'] ?? '');
                $used[$t] = ($used[$t] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        usort($rows, function ($a, $b) {
            return ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0)) ?: strcasecmp(RealEstate::typeName($a), RealEstate::typeName($b));
        });
        $missing = self::missingDefaults($rows);
        return view('realestate.types.index', ['rows' => $rows, 'used' => $used, 'missing' => $missing, 'error' => $error]);
    }

    /** The client's types (RealEstate::DEFAULT_TYPES) not in the list yet, by their key. */
    private static function missingDefaults(array $rows)
    {
        $keys = array_flip(array_filter(array_map(function ($r) { return (string)($r['key'] ?? ''); }, $rows), 'strlen'));
        return array_values(array_filter(RealEstate::DEFAULT_TYPES, function ($t) use ($keys) { return !isset($keys[$t[0]]); }));
    }

    /** "Add the client's list": adds the default types that are missing (never changes an existing one). */
    public function seed()
    {
        $db = app(Firestore::class);
        $rows = array_map(function ($r) { return $r['data'] + ['id' => $r['id']]; }, $db->query('re_property_types'));
        $writes = [];
        $order = count($rows);
        foreach (self::missingDefaults($rows) as [$key, $kind, $en, $fr, $ar]) {
            $id = RealEstate::newId();
            $writes[] = $db->write('set', 're_property_types/' . $id, [
                'id' => $id, 'key' => $key, 'names' => ['en' => $en, 'fr' => $fr, 'ar' => $ar], 'kind' => $kind, 'photo' => '',
                'order' => ++$order, 'isActive' => true, 'createdAt' => Value::serverTimestamp(), 'updatedAt' => Value::serverTimestamp(),
            ]);
        }
        if ($writes) {
            $db->batch($writes);
        }
        return redirect()->route('re.types')->with('re_ok', trans('lang.re_types_added', ['n' => count($writes)]));
    }

    public function create()
    {
        return view('realestate.types.form', ['row' => null]);
    }

    public function edit($id)
    {
        $doc = preg_match(RealEstate::ID, $id) ? app(Firestore::class)->get('re_property_types/' . $id) : null;
        if (!$doc) {
            return redirect()->route('re.types')->with('re_error', trans('lang.re_not_found'));
        }
        return view('realestate.types.form', ['row' => $doc['data'] + ['id' => $doc['id']]]);
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function update(Request $request, $id)
    {
        if (!preg_match(RealEstate::ID, $id)) {
            abort(404);
        }
        return $this->save($request, $id);
    }

    private function save(Request $request, $id)
    {
        $data = $request->validate([
            'name_en' => 'required|string|max:80',
            'name_fr' => 'nullable|string|max:80',
            'name_ar' => 'nullable|string|max:80',
            'kind' => 'required|in:land,building',
            'photo' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
            'order' => 'nullable|integer|min:0|max:9999',
        ]);
        $db = app(Firestore::class);
        $old = $id ? $db->get('re_property_types/' . $id) : null;
        if ($id && !$old) {
            return redirect()->route('re.types')->with('re_error', trans('lang.re_not_found'));
        }
        $id = $id ?: RealEstate::newId();
        $doc = [
            'id' => $id,
            'key' => (string)($old['data']['key'] ?? RealEstate::key($data['name_en'])),
            'names' => ['en' => trim($data['name_en']), 'fr' => trim((string)($data['name_fr'] ?? '')), 'ar' => trim((string)($data['name_ar'] ?? ''))],
            'kind' => $data['kind'],
            'photo' => (string)($data['photo'] ?? ''),
            'order' => (int)($data['order'] ?? 0),
            'isActive' => $request->boolean('isActive'),
            'createdAt' => $old['data']['createdAt'] ?? Value::serverTimestamp(),
            'updatedAt' => Value::serverTimestamp(),
        ];
        $db->batch([$db->write('set', 're_property_types/' . $id, $doc)]);
        return redirect()->route('re.types')->with('re_ok', trans('lang.re_type_saved'));
    }

    public function destroy($id)
    {
        $db = app(Firestore::class);
        if (!preg_match(RealEstate::ID, $id) || !$db->get('re_property_types/' . $id)) {
            return redirect()->route('re.types')->with('re_error', trans('lang.re_not_found'));
        }
        if ($db->query('re_properties', [['typeId', '==', $id]], [], 1)) {
            return redirect()->route('re.types')->with('re_error', trans('lang.re_type_in_use'));
        }
        $db->batch([$db->write('delete', 're_property_types/' . $id, [])]);
        return redirect()->route('re.types')->with('re_ok', trans('lang.re_type_deleted'));
    }

    /** The Active switch of the list: POST value (1|0). JSON. */
    public function toggle(Request $request, $id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(RealEstate::ID, (string)$id) ? $db->get('re_property_types/' . $id) : null;
        if (!$doc) {
            return response()->json(['ok' => false, 'message' => trans('lang.re_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db->batch([$db->write('update', 're_property_types/' . $id, ['isActive' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on,
            'message' => trans('lang.re_switch_' . ($on ? 'on' : 'off'), ['name' => RealEstate::typeName($doc['data'])])]);
    }
}
