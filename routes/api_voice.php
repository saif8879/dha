<?php

use App\Http\Controllers\Api\V1\VoiceCallingController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], '/webhooks/obd', [VoiceCallingController::class, 'webhook'])
    ->middleware('throttle:600,1')->name('api.v1.obd.webhook');
Route::prefix('/businesses/{business}/voice-calling')->middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('/', [VoiceCallingController::class, 'overview']);
    Route::get('/templates', [VoiceCallingController::class, 'templates']);
    Route::post('/templates', [VoiceCallingController::class, 'upload']);
    Route::post('/templates/{template}/review', [VoiceCallingController::class, 'review']);
    Route::get('/campaigns', [VoiceCallingController::class, 'campaigns']);
    Route::post('/campaigns', [VoiceCallingController::class, 'create']);
    Route::post('/campaigns/{campaign}/register', [VoiceCallingController::class, 'register']);
    Route::post('/campaigns/{campaign}/push', [VoiceCallingController::class, 'push']);
    Route::get('/campaigns/{campaign}/batches', [VoiceCallingController::class, 'batches']);
    Route::post('/campaigns/{campaign}/batches/{batch}/cancel', [VoiceCallingController::class, 'cancel']);
    Route::get('/reports', [VoiceCallingController::class, 'reports']);
    Route::get('/reports/export', [VoiceCallingController::class, 'export']);
});
