<?php

use App\Http\Controllers\Api\V1\LinkedInController;
use App\Http\Controllers\Api\V1\LinkedInPostController;
use Illuminate\Support\Facades\Route;

// LinkedIn returns the member here. The redirect URL in the LinkedIn Developer Portal must be exactly ${APP_URL}/api/v1/linkedin/callback.
Route::get('/linkedin/callback', [LinkedInController::class, 'callback'])->middleware('throttle:20,1,linkedin-callback')->name('api.linkedin.callback');

Route::prefix('/businesses/{business}/linkedin')->middleware(['auth:sanctum', 'tenant', 'throttle:120,1,linkedin'])->group(function () {
    Route::get('/', [LinkedInController::class, 'overview']);
    Route::post('/connect', [LinkedInController::class, 'connect'])->middleware('throttle:10,1,linkedin-connect');
    Route::get('/accounts', [LinkedInController::class, 'accounts']);
    Route::post('/accounts/{connection}/check', [LinkedInController::class, 'check'])->middleware('throttle:10,1,linkedin-check');
    Route::post('/accounts/{connection}/disconnect', [LinkedInController::class, 'disconnect']);
    Route::put('/settings', [LinkedInController::class, 'settings']);
    Route::post('/automation/pause', [LinkedInController::class, 'pause']);
    Route::post('/automation/resume', [LinkedInController::class, 'resume']);

    Route::get('/posts', [LinkedInPostController::class, 'index']);
    Route::post('/posts', [LinkedInPostController::class, 'store']);
    Route::post('/posts/bulk-approve', [LinkedInPostController::class, 'bulkApprove']);
    Route::post('/posts/bulk-schedule', [LinkedInPostController::class, 'bulkSchedule']);
    Route::get('/posts/{post}', [LinkedInPostController::class, 'show']);
    Route::put('/posts/{post}', [LinkedInPostController::class, 'update']);
    Route::delete('/posts/{post}', [LinkedInPostController::class, 'destroy']);
    Route::post('/posts/{post}/media', [LinkedInPostController::class, 'addMedia'])->middleware('throttle:30,1,linkedin-media');
    Route::delete('/posts/{post}/media/{media}', [LinkedInPostController::class, 'removeMedia']);
    Route::get('/posts/{post}/media/{media}/file', [LinkedInPostController::class, 'mediaFile'])->middleware('throttle:120,1,linkedin-media-file');
    Route::post('/posts/{post}/approve', [LinkedInPostController::class, 'approve']);
    Route::post('/posts/{post}/publish', [LinkedInPostController::class, 'publish'])->middleware('throttle:20,1,linkedin-publish');
    Route::post('/posts/{post}/schedule', [LinkedInPostController::class, 'schedule']);
    Route::post('/posts/{post}/queue', [LinkedInPostController::class, 'queue']);
    Route::post('/posts/{post}/cancel', [LinkedInPostController::class, 'cancel']);
    Route::post('/posts/{post}/unschedule', [LinkedInPostController::class, 'unschedule']);
    Route::post('/posts/{post}/duplicate', [LinkedInPostController::class, 'duplicate']);
    Route::post('/posts/{post}/retry', [LinkedInPostController::class, 'retry'])->middleware('throttle:20,1,linkedin-retry');
    Route::post('/posts/{post}/verify', [LinkedInPostController::class, 'verify']);

    Route::get('/calendar', [LinkedInPostController::class, 'calendar']);
    Route::get('/schedules', [LinkedInPostController::class, 'schedules']);
    Route::post('/schedules', [LinkedInPostController::class, 'storeSchedule']);
    Route::put('/schedules/{schedule}', [LinkedInPostController::class, 'updateSchedule']);
    Route::post('/schedules/{schedule}/{action}', [LinkedInPostController::class, 'scheduleStatus'])->whereIn('action', ['pause', 'resume', 'cancel']);

    Route::post('/ai/generate', [LinkedInPostController::class, 'generate'])->middleware('throttle:10,1,linkedin-ai');

    Route::get('/analytics', [LinkedInPostController::class, 'analytics']);
    Route::get('/analytics/export', [LinkedInPostController::class, 'export'])->middleware('throttle:10,1,linkedin-export');
    Route::post('/analytics/sync', [LinkedInPostController::class, 'syncAnalytics'])->middleware('throttle:5,1,linkedin-sync');
});
