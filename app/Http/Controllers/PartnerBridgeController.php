<?php

namespace App\Http\Controllers;

use App\Finance\PartnerBridge;
use Illuminate\Http\Request;

/** F11 phase 2: the Store panel's Partner Panel asks the admin's money engine (signed requests; see App\Finance\PartnerBridge). */
class PartnerBridgeController extends Controller
{
    public function handle(Request $request)
    {
        try {
            [$status, $body] = (new PartnerBridge())->handle($request->header('X-Bridge-Time'), $request->header('X-Bridge-Signature'), $request->getContent());
        } catch (\Throwable $e) {
            report($e);
            [$status, $body] = [500, ['ok' => false, 'message' => 'The admin panel could not do it. Nothing was changed.']];
        }
        return response()->json($body, $status, ['Cache-Control' => 'no-store']);
    }
}
