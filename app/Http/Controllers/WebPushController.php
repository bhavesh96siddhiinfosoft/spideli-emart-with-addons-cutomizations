<?php

namespace App\Http\Controllers;

use App\Support\WebPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * F83: an admin turns browser notifications on / off for the browser they use (My profile), and sends a test. The token
 * comes from the page (Firebase Messaging getToken with the public key); it is kept in web_push_tokens for this admin.
 */
class WebPushController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function subscribe(Request $request)
    {
        $s = WebPush::settings();
        $token = (string)$request->input('token', '');
        if (!$s['enabled']) {
            return response()->json(['ok' => false, 'message' => trans('lang.wp_off')], 409);
        }
        if (!WebPush::validToken($token)) {
            return response()->json(['ok' => false, 'message' => trans('lang.wp_failed')], 422);
        }
        try {
            WebPush::save($token, 'admin', (string)Auth::id(), ['browser' => mb_substr((string)$request->userAgent(), 0, 160)]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => trans('lang.wp_failed')], 500);
        }
        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request)
    {
        try {
            WebPush::forget((string)$request->input('token', ''));
        } catch (\Throwable $e) {
            return response()->json(['ok' => false], 500);
        }
        return response()->json(['ok' => true]);
    }

    public function test(Request $request)
    {
        $tokens = WebPush::tokensOf('admin', [(string)Auth::id()]);
        $sent = WebPush::send($tokens, ['title' => trans('lang.wp_test_title'), 'body' => trans('lang.wp_test_body'),
            'url' => route('users.profile'), 'tag' => 'test']);
        return response()->json(['ok' => $sent > 0, 'sent' => $sent, 'message' => $sent > 0 ? trans('lang.wp_test_sent') : trans('lang.wp_test_none')]);
    }
}
