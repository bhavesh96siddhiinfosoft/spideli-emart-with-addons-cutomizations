<?php

namespace App\Http\Controllers;

use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * F37 (client): "Have a system log of the actions of all users of the admin
 * web panel." The page (permission system-log), its CSV export, and the
 * endpoint the panel's pages send their Firestore writes to.
 */
class SystemLogController extends Controller
{
    const OPS = ['create', 'set', 'update', 'delete'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    /** The filtered entries (newest first). */
    private function query(Request $request, array &$f)
    {
        $f = [
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$request->input('from')) ? $request->input('from') : now()->subDays(7)->format('Y-m-d'),
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$request->input('to')) ? $request->input('to') : now()->format('Y-m-d'),
            'admin' => (string)$request->input('admin', ''),
            'action' => in_array($request->input('action'), ActivityLog::ACTIONS, true) ? $request->input('action') : '',
            'collection' => mb_substr(trim((string)$request->input('collection', '')), 0, 100),
            'q' => mb_substr(trim((string)$request->input('q', '')), 0, 100),
        ];
        $q = DB::table('admin_activity_logs')
            ->where('created_at', '>=', $f['from'] . ' 00:00:00')
            ->where('created_at', '<', date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00');
        if ($f['admin'] !== '') {
            $q->where('admin_id', (int)$f['admin']);
        }
        if ($f['action'] !== '') {
            $q->where('action', $f['action']);
        }
        if ($f['collection'] !== '') {
            $q->where('collection', $f['collection']);
        }
        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $q->where(function ($w) use ($like) {
                $w->where('doc_id', 'like', $like)->orWhere('doc_path', 'like', $like)->orWhere('fields', 'like', $like)
                    ->orWhere('page', 'like', $like)->orWhere('admin_email', 'like', $like)->orWhere('ip', 'like', $like);
            });
        }
        return $q->orderBy('created_at', 'desc')->orderBy('id', 'desc');
    }

    public function index(Request $request)
    {
        ActivityLog::prune();
        $f = [];
        $rows = $this->query($request, $f)->paginate(50)->withQueryString();
        return view('system_log.index', [
            'rows' => $rows, 'f' => $f,
            'admins' => DB::table('users')->orderBy('name')->get(['id', 'name', 'email']),
            'collections' => DB::table('admin_activity_logs')->whereNotNull('collection')->where('created_at', '>=', now()->subDays(90))
                ->distinct()->orderBy('collection')->limit(300)->pluck('collection'),
        ]);
    }

    public function export(Request $request)
    {
        $f = [];
        $query = $this->query($request, $f);
        $name = 'system-log-' . $f['from'] . '-to-' . $f['to'] . '.csv';
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Admin', 'E-mail', 'Action', 'Record type', 'Record', 'Path', 'Method', 'Status', 'Fields', 'Page', 'Source', 'IP']);
            $query->limit(50000)->chunk(1000, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    $cells = [$r->created_at, $r->admin_name, $r->admin_email, $r->action, $r->collection, $r->doc_id, $r->doc_path, $r->method, $r->status, $r->fields, $r->page, $r->source, $r->ip];
                    // a cell starting with = + - @ is not read as a formula by a spreadsheet
                    fputcsv($out, array_map(function ($c) { $c = (string)$c; return $c !== '' && strpbrk($c[0], '=+-@') !== false ? "'" . $c : $c; }, $cells));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** The writes the panel's pages made to Firestore (public/js/spideli-activity.js). */
    public function record(Request $request)
    {
        $entries = $request->input('entries');
        if (!is_array($entries)) {
            return response()->json(['ok' => false], 422);
        }
        $saved = 0;
        foreach (array_slice($entries, 0, 100) as $e) {
            if (!is_array($e)) {
                continue;
            }
            $op = (string)($e['op'] ?? '');
            $path = (string)($e['path'] ?? '');
            if (!in_array($op, self::OPS, true) || strlen($path) > 500 || !preg_match('#^[A-Za-z0-9_\-]+(/[^/\s]+)+$#', $path)) {
                continue;
            }
            $parts = explode('/', $path);
            $saved += ActivityLog::record($op, [
                'collection' => count($parts) > 2 ? $parts[0] . '/…/' . $parts[count($parts) - 2] : $parts[0],
                'doc_id' => end($parts),
                'doc_path' => $path,
                'fields' => is_array($e['fields'] ?? null) ? $e['fields'] : null,
                'page' => ActivityLog::pagePath($e['page'] ?? ''),
                'source' => 'browser',
            ]) ? 1 : 0;
        }
        return response()->json(['ok' => true, 'saved' => $saved]);
    }
}
