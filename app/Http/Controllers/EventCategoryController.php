<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Value;
use App\Helpers\EventTickets;
use Illuminate\Http\Request;

/**
 * F5: Event Management > Categories (concert, show, sport, conference, ...): event_categories/{id}
 * {id, title, description, photo, order, isActive, createdAt, updatedAt}. Shared by every Event section.
 */
class EventCategoryController extends Controller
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
            $rows = array_map(function ($r) { return $r['data'] + ['id' => $r['id']]; }, $db->query('event_categories'));
            foreach ($db->query('events') as $e) {
                $c = (string)($e['data']['categoryId'] ?? '');
                $used[$c] = ($used[$c] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }
        usort($rows, function ($a, $b) {
            return ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0)) ?: strcasecmp($a['title'] ?? '', $b['title'] ?? '');
        });
        return view('events.categories.index', ['rows' => $rows, 'used' => $used, 'error' => $error]);
    }

    public function create()
    {
        return view('events.categories.form', ['row' => null]);
    }

    public function edit($id)
    {
        $doc = preg_match(EventTickets::ID, $id) ? app(Firestore::class)->get('event_categories/' . $id) : null;
        if (!$doc) {
            return redirect()->route('event-categories')->with('event_error', trans('lang.event_not_found'));
        }
        return view('events.categories.form', ['row' => $doc['data'] + ['id' => $doc['id']]]);
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function update(Request $request, $id)
    {
        if (!preg_match(EventTickets::ID, $id)) {
            abort(404);
        }
        return $this->save($request, $id);
    }

    private function save(Request $request, $id)
    {
        $data = $request->validate([
            'title' => 'required|string|max:80',
            'description' => 'nullable|string|max:500',
            'photo' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
            'order' => 'nullable|integer|min:0|max:9999',
        ]);
        $db = app(Firestore::class);
        $old = $id ? $db->get('event_categories/' . $id) : null;
        if ($id && !$old) {
            return redirect()->route('event-categories')->with('event_error', trans('lang.event_not_found'));
        }
        $id = $id ?: self::newId();
        $doc = [
            'id' => $id,
            'title' => trim($data['title']),
            'description' => trim((string)($data['description'] ?? '')),
            'photo' => (string)($data['photo'] ?? ''),
            'order' => (int)($data['order'] ?? 0),
            'isActive' => $request->boolean('isActive'),
            'createdAt' => $old['data']['createdAt'] ?? Value::serverTimestamp(),
            'updatedAt' => Value::serverTimestamp(),
        ];
        $db->batch([$db->write('set', 'event_categories/' . $id, $doc)]);
        return redirect()->route('event-categories')->with('event_ok', trans('lang.event_category_saved'));
    }

    public function destroy($id)
    {
        $db = app(Firestore::class);
        if (!preg_match(EventTickets::ID, $id) || !$db->get('event_categories/' . $id)) {
            return redirect()->route('event-categories')->with('event_error', trans('lang.event_not_found'));
        }
        if ($db->query('events', [['categoryId', '==', $id]], [], 1)) {
            return redirect()->route('event-categories')->with('event_error', trans('lang.event_category_in_use'));
        }
        $db->batch([$db->write('delete', 'event_categories/' . $id, [])]);
        return redirect()->route('event-categories')->with('event_ok', trans('lang.event_category_deleted'));
    }

    public static function newId()
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(24))), 0, 20);
    }

    /** The Active switch of the list: POST value (1|0). JSON. */
    public function toggle(Request $request, $id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(EventTickets::ID, (string)$id) ? $db->get('event_categories/' . $id) : null;
        if (!$doc) {
            return response()->json(['ok' => false, 'message' => trans('lang.event_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db->batch([$db->write('update', 'event_categories/' . $id, ['isActive' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on,
            'message' => trans('lang.event_switch_active_' . ($on ? 'on' : 'off'), ['name' => $doc['data']['title'] ?? ''])]);
    }

    /** Deletes the chosen ones that no event uses. JSON: deleted, skipped, message. */
    public function destroyMany(Request $request)
    {
        $db = app(Firestore::class);
        $deleted = 0;
        $skipped = [];
        foreach (array_slice(array_unique(array_filter((array)$request->input('ids', []), 'is_string')), 0, 200) as $id) {
            $doc = preg_match(EventTickets::ID, $id) ? $db->get('event_categories/' . $id) : null;
            if (!$doc) {
                continue;
            }
            if ($db->query('events', [['categoryId', '==', $id]], [], 1)) {
                $skipped[] = (string)($doc['data']['title'] ?? $id);
                continue;
            }
            $db->batch([$db->write('delete', 'event_categories/' . $id, [])]);
            $deleted++;
        }
        return response()->json(['ok' => true, 'deleted' => $deleted, 'skipped' => $skipped,
            'message' => trans('lang.event_deleted_n', ['n' => $deleted]) . ($skipped ? ' ' . trans('lang.event_not_deleted_used', ['names' => implode(', ', $skipped)]) : '')]);
    }
}
