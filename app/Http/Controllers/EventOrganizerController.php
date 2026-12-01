<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Value;
use App\Helpers\EventTickets;
use Illuminate\Http\Request;

/**
 * F5: Event Management > Organizers (shown on the event page): event_organizers/{id}
 * {id, name, logo, description, phone, email, website, isActive, createdAt, updatedAt}.
 */
class EventOrganizerController extends Controller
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
            $rows = array_map(function ($r) { return $r['data'] + ['id' => $r['id']]; }, $db->query('event_organizers'));
            foreach ($db->query('events') as $e) {
                $o = (string)($e['data']['organizerId'] ?? '');
                $used[$o] = ($used[$o] ?? 0) + 1;
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.event_read_error');
        }
        usort($rows, function ($a, $b) {
            return strcasecmp($a['name'] ?? '', $b['name'] ?? '');
        });
        return view('events.organizers.index', ['rows' => $rows, 'used' => $used, 'error' => $error]);
    }

    public function create()
    {
        return view('events.organizers.form', ['row' => null]);
    }

    public function edit($id)
    {
        $doc = preg_match(EventTickets::ID, $id) ? app(Firestore::class)->get('event_organizers/' . $id) : null;
        if (!$doc) {
            return redirect()->route('event-organizers')->with('event_error', trans('lang.event_not_found'));
        }
        return view('events.organizers.form', ['row' => $doc['data'] + ['id' => $doc['id']]]);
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
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'logo' => ['nullable', 'string', 'max:1000', 'regex:#^https://#i'],
            'countryCode' => ['nullable', 'string', 'regex:/^[0-9]{1,4}$/'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 ]*$/'],
            'email' => 'nullable|email|max:150',
            'website' => ['nullable', 'string', 'max:300', 'regex:#^https?://#i'],
        ]);
        $db = app(Firestore::class);
        $old = $id ? $db->get('event_organizers/' . $id) : null;
        if ($id && !$old) {
            return redirect()->route('event-organizers')->with('event_error', trans('lang.event_not_found'));
        }
        $id = $id ?: EventCategoryController::newId();
        $doc = [
            'id' => $id,
            'name' => trim($data['name']),
            'description' => trim((string)($data['description'] ?? '')),
            'logo' => (string)($data['logo'] ?? ''),
            // the phone as on the user form: a country code chosen from the list, and the number
            'countryCode' => ($cc = (string)($data['countryCode'] ?? '')) !== '' ? '+' . $cc : '',
            'phoneNumber' => $num = preg_replace('/\s+/', '', (string)($data['phone'] ?? '')),
            'phone' => $num !== '' ? trim(($cc !== '' ? '+' . $cc . ' ' : '') . $num) : '',
            'email' => trim((string)($data['email'] ?? '')),
            'website' => trim((string)($data['website'] ?? '')),
            'isActive' => $request->boolean('isActive'),
            'createdAt' => $old['data']['createdAt'] ?? Value::serverTimestamp(),
            'updatedAt' => Value::serverTimestamp(),
        ];
        $db->batch([$db->write('set', 'event_organizers/' . $id, $doc)]);
        return redirect()->route('event-organizers')->with('event_ok', trans('lang.event_organizer_saved'));
    }

    public function destroy($id)
    {
        $db = app(Firestore::class);
        if (!preg_match(EventTickets::ID, $id) || !$db->get('event_organizers/' . $id)) {
            return redirect()->route('event-organizers')->with('event_error', trans('lang.event_not_found'));
        }
        if ($db->query('events', [['organizerId', '==', $id]], [], 1)) {
            return redirect()->route('event-organizers')->with('event_error', trans('lang.event_organizer_in_use'));
        }
        $db->batch([$db->write('delete', 'event_organizers/' . $id, [])]);
        return redirect()->route('event-organizers')->with('event_ok', trans('lang.event_organizer_deleted'));
    }

    /** The Active switch of the list: POST value (1|0). JSON. */
    public function toggle(Request $request, $id)
    {
        $db = app(Firestore::class);
        $doc = preg_match(EventTickets::ID, (string)$id) ? $db->get('event_organizers/' . $id) : null;
        if (!$doc) {
            return response()->json(['ok' => false, 'message' => trans('lang.event_not_found')], 404);
        }
        $on = $request->boolean('value');
        $db->batch([$db->write('update', 'event_organizers/' . $id, ['isActive' => $on, 'updatedAt' => Value::serverTimestamp()])]);
        return response()->json(['ok' => true, 'value' => $on,
            'message' => trans('lang.event_switch_active_' . ($on ? 'on' : 'off'), ['name' => $doc['data']['name'] ?? ''])]);
    }

    /** Deletes the chosen ones that no event uses. JSON: deleted, skipped, message. */
    public function destroyMany(Request $request)
    {
        $db = app(Firestore::class);
        $deleted = 0;
        $skipped = [];
        foreach (array_slice(array_unique(array_filter((array)$request->input('ids', []), 'is_string')), 0, 200) as $id) {
            $doc = preg_match(EventTickets::ID, $id) ? $db->get('event_organizers/' . $id) : null;
            if (!$doc) {
                continue;
            }
            if ($db->query('events', [['organizerId', '==', $id]], [], 1)) {
                $skipped[] = (string)($doc['data']['name'] ?? $id);
                continue;
            }
            $db->batch([$db->write('delete', 'event_organizers/' . $id, [])]);
            $deleted++;
        }
        return response()->json(['ok' => true, 'deleted' => $deleted, 'skipped' => $skipped,
            'message' => trans('lang.event_deleted_n', ['n' => $deleted]) . ($skipped ? ' ' . trans('lang.event_not_deleted_used', ['names' => implode(', ', $skipped)]) : '')]);
    }
}
