<?php

namespace App\Http\Middleware;

use App\Support\ActivityLog;
use Closure;
use Illuminate\Http\UploadedFile;

/**
 * F37: every change an admin sends to the panel's server (POST, PUT, PATCH,
 * DELETE) goes to the system log, with what was sent (secrets hidden) and
 * whether it worked. Reads (GET) are not logged.
 */
class LogAdminRequests
{
    /** Not changes, or logged elsewhere (sign-in / sign-out by the auth events, browser saves by their own endpoint). */
    const SKIP = ['system-log.record', 'firebase-auth.check', 'login', 'logout', 'changeLang'];

    public function handle($request, Closure $next)
    {
        $response = $next($request);
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true) || !auth()->check()) {
            return $response;
        }
        $route = $request->route();
        $name = $route ? $route->getName() : null;
        if ($name !== null && in_array($name, self::SKIP, true)) {
            return $response;
        }
        $fields = [];
        foreach ($request->except(['_token', '_method']) as $k => $v) {
            $fields[$k] = $v instanceof UploadedFile ? '(file ' . $v->getClientOriginalName() . ')' : $v;
        }
        foreach ($request->allFiles() as $k => $f) {
            if (!isset($fields[$k])) {
                $fields[$k] = '(file)';
            }
        }
        $params = $route ? array_filter($route->parameters(), 'is_scalar') : [];
        ActivityLog::record('request', [
            'collection' => $name ?: ('/' . ltrim($request->path(), '/')),
            'doc_id' => $params ? (string)end($params) : null,
            'doc_path' => '/' . ltrim($request->path(), '/'),
            'method' => $request->method(),
            'status' => method_exists($response, 'getStatusCode') ? $response->getStatusCode() : null,
            'fields' => $fields,
            'page' => ActivityLog::pagePath($request->headers->get('referer')),
            'source' => 'server',
        ]);
        return $response;
    }
}
