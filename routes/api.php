<?php

use App\Http\Controllers\CheckDataController;
use App\Http\Controllers\ClickIdController;
use App\Http\Controllers\PartnerHashController;
use App\Http\Controllers\StatasticController;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\sub\PinSubscribeController;
use App\Http\Controllers\sub\ReportController;
use App\Http\Controllers\sub\SubscribeController;
use App\Http\Controllers\TestController;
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

// Add clickid log url
Route::post('/addData', [ClickIdController::class, 'insertClickID']);
// Add API data clickid log url
Route::post('/addDataWRAPI', [ClickIdController::class, 'insertClickIdAPI']);

Route::match(['get', 'post'], '/sub/notification', [ReportController::class, 'notification']);
Route::post('/sub/delivery ', [SubscribeController::class, 'smsDeliveryAction']);

// check number url
Route::post('/checkEmail', [CheckDataController::class, 'checkEmailSubscription'])->middleware('lumora.key:lumora_app');

// check msisdn in admin
Route::post('/checkNumber', [StatasticController::class, 'checkApiNumber']);

// download data to admin
Route::post('/raw', [StatasticController::class, 'getRawDataAPI'])->middleware('api.key');
Route::post('/rawAdmin', [StatasticController::class, 'getRawDataAPIAdmin'])->middleware('api.key');
Route::post('/getRawDataAPI', [StatasticController::class, 'getRawDataAPIAction'])->middleware('api.key');
Route::post('/admin-raw-csv', [StatasticController::class, 'getRawDataAPICSV']);

// lumora.example flow: step 1 records the email, step 2 (button click on
// the lumora payment page) resolves the hashed email and creates the
// Stripe subscription/clientSecret.
Route::match(['get', 'post'], '/confirm-email-generation', [PinSubscribeController::class, 'addEmailLumora']);
Route::post('/create_api', [PartnerHashController::class, 'createApi']);
Route::post('/confirm-pin-verification', [PinSubscribeController::class, 'checkPin'])->middleware('add.pin');
Route::post('/close-subscription', [PinSubscribeController::class, 'sendCloseSubscriptionRequest'])->middleware('lumora.key:lumora_app');

Route::post('/get-lumora-email', [PinSubscribeController::class, 'getLumoraEmail'])->middleware('lumora.key:lumora_app');

// Stripe email-based subscription flow
Route::post('/stripe/register', [StripeController::class, 'register']);
Route::post('/stripe/webhook', [StripeController::class, 'webhook']);

// check user flag in service access
Route::post('/checkUnqId', [CheckDataController::class, 'checkUniqueId'])->middleware('api.key');
Route::post('/addBlackList', [CheckDataController::class, 'addBlackList']);

Route::post('/events', [CheckDataController::class, 'insertEvents']);

// test url
Route::match(['get', 'post'], '/test', [TestController::class, 'test']);

Route::get('/insertClickLogTemp', [ClickIdController::class, 'insertClickLogTemp']);

Route::get('/delClickLog', [ClickIdController::class, 'delClickLog']);

Route::post('/blockNumber', [CheckDataController::class, 'blockNumber']);

Route::post('/getLookupData', [StatasticController::class, 'getLookupData']);

Route::post('/report-data', [StatasticController::class, 'getReportDailyData'])->middleware('api.key');
Route::post('/report-rebills', [StatasticController::class, 'getReportDataWithRebills'])->middleware('api.key');
