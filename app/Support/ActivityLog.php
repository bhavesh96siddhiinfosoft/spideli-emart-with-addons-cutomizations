<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * F37 (client): the admin panel's system log (table admin_activity_logs).
 * Never throws: a log that cannot be written must not stop what the admin is
 * doing. Secrets are hidden, long values cut, and entries older than 12
 * months are removed from time to time (no cron needed).
 */
class ActivityLog
{
    const KEEP_DAYS = 365;
    const SECRET = '/(pass(word)?|secret|token|api[_-]?key|private|credential|otp|\bpin\b|cvv|card[_-]?number|iban|signature|service[_-]?json|service[_-]?account)/i';
    const ACTIONS = ['sign_in', 'sign_in_failed', 'sign_out', 'create', 'set', 'update', 'delete', 'request'];

    /** A value as it is kept: secrets hidden, strings and lists cut. */
    public static function clean($value, $key = '', $depth = 0)
    {
        if (is_string($key) && $key !== '' && preg_match(self::SECRET, $key)) {
            return '***';
        }
        if (is_array($value)) {
            if ($depth >= 3) {
                return '[…]';
            }
            $out = [];
            $i = 0;
            foreach ($value as $k => $v) {
                if ($i++ >= 60) {
                    $out['…'] = (count($value) - 60) . ' more';
                    break;
                }
                $out[$k] = self::clean($v, is_string($k) ? $k : $key, $depth + 1);
            }
            return $out;
        }
        if (is_object($value)) {
            return method_exists($value, '__toString') ? self::clean((string)$value, $key, $depth) : '(' . class_basename($value) . ')';
        }
        if (is_string($value)) {
            return mb_strlen($value) > 300 ? mb_substr($value, 0, 300) . '…' : $value;
        }
        return $value;
    }

    /** The JSON kept for an entry's fields, at most about 8 KB. */
    public static function fieldsJson($fields)
    {
        if ($fields === null || $fields === []) {
            return null;
        }
        $json = json_encode(self::clean($fields), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($json === false) {
            return null;
        }
        if (strlen($json) > 8000) {
            $keys = is_array($fields) ? array_keys($fields) : [];
            $json = json_encode(['(too long)' => 'fields: ' . mb_substr(implode(', ', $keys), 0, 2000)], JSON_UNESCAPED_UNICODE);
        }
        return $json;
    }

    /**
     * One entry. $who: an admin user (default: the signed-in one), or null.
     * Returns true when it was written.
     */
    public static function record($action, array $entry = [], $who = 'current')
    {
        try {
            $user = $who === 'current' ? Auth::user() : $who;
            $request = request();
            DB::table('admin_activity_logs')->insert([
                'admin_id' => $user->id ?? null,
                'admin_email' => mb_substr((string)($entry['email'] ?? ($user->email ?? '')), 0, 191) ?: null,
                'admin_name' => mb_substr((string)($user->name ?? ''), 0, 191) ?: null,
                'action' => in_array($action, self::ACTIONS, true) ? $action : 'request',
                'collection' => isset($entry['collection']) ? mb_substr((string)$entry['collection'], 0, 100) : null,
                'doc_id' => isset($entry['doc_id']) ? mb_substr((string)$entry['doc_id'], 0, 191) : null,
                'doc_path' => isset($entry['doc_path']) ? mb_substr((string)$entry['doc_path'], 0, 500) : null,
                'method' => isset($entry['method']) ? mb_substr((string)$entry['method'], 0, 10) : null,
                'status' => isset($entry['status']) ? (int)$entry['status'] : null,
                'fields' => self::fieldsJson($entry['fields'] ?? null),
                'page' => mb_substr((string)($entry['page'] ?? ''), 0, 300) ?: null,
                'source' => ($entry['source'] ?? 'server') === 'browser' ? 'browser' : 'server',
                'ip' => $request ? $request->ip() : null,
                'user_agent' => $request ? mb_substr((string)$request->userAgent(), 0, 300) : null,
                'created_at' => now(),
            ]);
            if (random_int(1, 300) === 1) {
                self::prune();
            }
            return true;
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }

    /** Entries older than 12 months are removed (in small steps). */
    public static function prune()
    {
        try {
            return DB::table('admin_activity_logs')->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->limit(5000)->delete();
        } catch (\Throwable $e) {
            report($e);
            return 0;
        }
    }

    /** The path of a URL (no domain, no query), for the "page" column. */
    public static function pagePath($url)
    {
        $path = parse_url((string)$url, PHP_URL_PATH);
        return is_string($path) ? mb_substr($path, 0, 300) : null;
    }
}
