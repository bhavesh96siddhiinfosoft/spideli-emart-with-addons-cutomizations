<?php

namespace App\Http\Controllers;

use App\Finance\Audit;
use App\Finance\Firestore;
use App\Finance\Value;
use Illuminate\Http\Request;

/**
 * F93 (client, 28 Dec 2026): who gets the stores' wholesale prices in E-commerce and Multivendor. settings/wholesale:
 *   audience "business" (approved business accounts only: the rule of 30 Sep, and the default when the setting is missing)
 *          | "everyone" (every customer; a product a store marked "business accounts only" stays so).
 * Read by the website (pages and cart pricing) and the apps.
 */
class WholesaleSettingsController extends Controller
{
    const DOC = 'settings/wholesale';

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function edit()
    {
        $doc = app(Firestore::class)->get(self::DOC)['data'] ?? [];
        return view('settings.app.wholesale', ['audience' => ($doc['audience'] ?? '') === 'everyone' ? 'everyone' : 'business']);
    }

    public function save(Request $request)
    {
        $request->validate(['audience' => 'required|in:business,everyone']);
        $db = app(Firestore::class);
        $before = $db->get(self::DOC)['data'] ?? [];
        $audience = $request->input('audience');
        if (($before['audience'] ?? 'business') !== $audience || !isset($before['audience'])) {
            $db->batch([
                $db->write('set', self::DOC, ['audience' => $audience, 'updatedAt' => Value::serverTimestamp()]),
                Audit::write($db, 'settings.wholesale', 'settings', 'wholesale', ['audience' => $before['audience'] ?? 'business'], ['audience' => $audience]),
            ]);
        }
        return redirect()->route('settings.app.wholesale')->with('success', trans('lang.f93_saved'));
    }
}
