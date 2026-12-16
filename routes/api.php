<?php

use App\Http\Controllers\Api\OneLinkController;
use App\Http\Controllers\Api\OneLinkTestVoucherController;
use App\Http\Middleware\OneLinkAuth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1LINK / BOP bill payment API
|--------------------------------------------------------------------------
| Base URL to give BOP: https://<your-domain>/api/onelink
| No session / CSRF (api middleware group). Auth: OneLinkAuth (IP whitelist + bearer token).
*/

Route::prefix('onelink')
    ->middleware([OneLinkAuth::class, 'throttle:onelink'])
    ->controller(OneLinkController::class)
    ->group(function () {
        Route::post('/inquiry', 'inquiry')->name('onelink.inquiry');
        Route::post('/payment', 'payment')->name('onelink.payment');
    });

// Creates the dummy vouchers for BOP's testing. Off unless ONELINK_TEST_KEY is set; refused in production.
Route::post('/onelink-test/vouchers', [OneLinkTestVoucherController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('onelink.test-vouchers');
