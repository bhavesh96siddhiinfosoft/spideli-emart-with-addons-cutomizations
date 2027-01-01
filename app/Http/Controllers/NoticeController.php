<?php

namespace App\Http\Controllers;

use App\Support\WebPushEvents;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * F83: the bell of the admin header. The latest notices of the kinds this admin's role can open (admin_notices, written by
 * the every-minute job), how many are new since the admin last opened the bell, and "seen".
 */
class NoticeController extends Controller
{
    const SHOW = 20;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        $kinds = WebPushEvents::kindsFor($user);
        if (!$kinds) {
            return response()->json(['unseen' => 0, 'items' => []]);
        }
        $seen = $user->notices_seen_at ? Carbon::parse($user->notices_seen_at) : Carbon::now()->subDay();
        $rows = DB::table('admin_notices')->whereIn('kind', $kinds)->orderByDesc('created_at')->orderByDesc('id')->limit(self::SHOW)->get();
        $items = [];
        foreach ($rows as $r) {
            [, $route, $text] = WebPushEvents::meta($r->kind);
            $at = Carbon::parse($r->created_at);
            $items[] = [
                'title' => trans('lang.' . $text . '_title'),
                'body' => trans_choice('lang.' . $text . '_body', (int)$r->count, ['count' => (int)$r->count]),
                'url' => Route::has($route) ? route($route) : '',
                'ago' => $at->diffForHumans(),
                'new' => $at->gt($seen),
            ];
        }
        $unseen = DB::table('admin_notices')->whereIn('kind', $kinds)->where('created_at', '>', $seen->format('Y-m-d H:i:s'))->count();
        return response()->json(['unseen' => $unseen, 'items' => $items]);
    }

    public function seen()
    {
        $user = Auth::user();
        $user->forceFill(['notices_seen_at' => Carbon::now()])->save();
        return response()->json(['ok' => true]);
    }
}
