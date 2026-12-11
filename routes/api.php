<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/* Push relay for the customer apps and website (Finance spec 1.6): the caller
 * is the Firebase ID token; limits per account are in App\Finance\PushRelay. */
Route::post('/push', [App\Http\Controllers\PushRelayController::class, 'send'])
    ->withoutMiddleware('throttle:api')
    ->middleware('throttle:push-relay')
    ->name('push.relay');

/* F11 phase 2: the Partner Panel (Store panel) asks the Finance engine; signed with the shared service account key. */
Route::post('/partner-bridge', [App\Http\Controllers\PartnerBridgeController::class, 'handle'])
    ->withoutMiddleware('throttle:api')
    ->middleware('throttle:600,1')
    ->name('partner.bridge');
