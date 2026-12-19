<?php

use App\Http\Controllers\Api\V1\VoiceCallingController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], '/webhooks/obd', [VoiceCallingController::class, 'webhook'])
    ->middleware('throttle:600,1')->name('api.v1.obd.webhook');
Route::prefix('/businesses/{business}/voice-calling')->middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('/', [VoiceCallingController::class, 'overview']);
    Route::get('/live', [VoiceCallingController::class, 'live']);
    // AI studio: the script writer, the AI voices and the recording they produce.
    Route::get('/voices', [VoiceCallingController::class, 'voices']);
    Route::post('/scripts/draft', [VoiceCallingController::class, 'draftScript'])->middleware('throttle:20,1');
    Route::get('/templates', [VoiceCallingController::class, 'templates']);
    Route::post('/templates', [VoiceCallingController::class, 'upload']);
    Route::post('/templates/generate', [VoiceCallingController::class, 'generateTemplate'])->middleware('throttle:20,1');
    Route::post('/templates/{template}/review', [VoiceCallingController::class, 'review']);
    Route::get('/audience/preview', [VoiceCallingController::class, 'audiencePreview']);
    Route::get('/campaigns', [VoiceCallingController::class, 'campaigns']);
    Route::post('/campaigns', [VoiceCallingController::class, 'create']);
    Route::get('/campaigns/{campaign}', [VoiceCallingController::class, 'show']);
    Route::post('/campaigns/{campaign}/register', [VoiceCallingController::class, 'register']);
    Route::post('/campaigns/{campaign}/push', [VoiceCallingController::class, 'push']);
    Route::post('/campaigns/{campaign}/insights', [VoiceCallingController::class, 'insights'])->middleware('throttle:10,1');
    Route::get('/campaigns/{campaign}/recipients', [VoiceCallingController::class, 'campaignRecipients']);
    Route::get('/campaigns/{campaign}/batches', [VoiceCallingController::class, 'batches']);
    Route::post('/campaigns/{campaign}/batches/{batch}/cancel', [VoiceCallingController::class, 'cancel']);
    Route::get('/calls/{recipient}', [VoiceCallingController::class, 'call'])->whereNumber('recipient');
    Route::get('/do-not-call', [VoiceCallingController::class, 'doNotCall']);
    Route::post('/do-not-call', [VoiceCallingController::class, 'addDoNotCall']);
    Route::post('/do-not-call/{entry}/remove', [VoiceCallingController::class, 'removeDoNotCall'])->whereNumber('entry');
    Route::get('/reports', [VoiceCallingController::class, 'reports']);
    Route::get('/reports/export', [VoiceCallingController::class, 'export']);
});
