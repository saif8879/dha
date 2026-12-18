<?php

use App\Http\Controllers\Api\V1\SocialController;
use App\Http\Controllers\Api\V1\SocialInboxController;
use App\Http\Controllers\Api\V1\SocialLeadFormController;
use App\Http\Controllers\Api\V1\SocialPostController;
use App\Http\Controllers\Api\V1\SocialWebhookController;
use App\Models\SocialConnection;
use Illuminate\Support\Facades\Route;

// Instagram and Threads. Redirect URLs to save in the Meta app: ${APP_URL}/api/v1/instagram/callback and ${APP_URL}/api/v1/threads/callback.
Route::get('/instagram/callback', [SocialController::class, 'callback'])->defaults('provider', 'instagram')->middleware('throttle:20,1,social-callback')->name('api.instagram.callback');
Route::get('/threads/callback', [SocialController::class, 'callback'])->defaults('provider', 'threads')->middleware('throttle:20,1,social-callback')->name('api.threads.callback');
Route::get('/facebook/callback', [SocialController::class, 'callback'])->defaults('provider', 'facebook')->middleware('throttle:20,1,social-callback')->name('api.facebook.callback');
Route::post('/facebook/pages/select', [SocialController::class, 'selectFacebookPage'])->middleware('throttle:20,1,social-callback')->name('api.facebook.select-page');

// Webhooks (callback URL ${APP_URL}/api/v1/webhooks/{instagram|threads}); the POST body is checked against X-Hub-Signature-256.
Route::get('/webhooks/{provider}', [SocialWebhookController::class, 'verify'])->whereIn('provider', ['instagram', 'threads'])->middleware('throttle:30,1,social-webhook-verify');
Route::post('/webhooks/{provider}', [SocialWebhookController::class, 'receive'])->whereIn('provider', ['instagram', 'threads'])->middleware('throttle:600,1,social-webhook');
Route::post('/{provider}/deauthorize', [SocialWebhookController::class, 'deauthorize'])->whereIn('provider', SocialConnection::PUBLISHING_PROVIDERS)->middleware('throttle:60,1,social-deauth');
Route::post('/{provider}/data-deletion', [SocialWebhookController::class, 'dataDeletion'])->whereIn('provider', SocialConnection::PUBLISHING_PROVIDERS)->middleware('throttle:60,1,social-deauth');
Route::get('/social/deletion/{code}', [SocialWebhookController::class, 'deletionStatus'])->where('code', '[a-z0-9]{26}')->middleware('throttle:60,1,social-deauth');
// Meta downloads post media through this signed, expiring link.
Route::get('/social/media/{media}', [SocialWebhookController::class, 'media'])->where('media', '[0-9A-Za-z]{26}')->middleware(['signed', 'throttle:120,1,social-media'])->name('social.media.public');

Route::prefix('/businesses/{business}/social')->middleware(['auth:sanctum', 'tenant', 'throttle:180,1,social'])->group(function () {
    Route::get('/', [SocialController::class, 'overview']);
    Route::post('/connect/{provider}', [SocialController::class, 'connect'])->whereIn('provider', SocialConnection::PUBLISHING_PROVIDERS)->middleware('throttle:10,1,social-connect');
    Route::get('/accounts', [SocialController::class, 'accounts']);
    Route::post('/accounts/{connection}/check', [SocialController::class, 'check'])->middleware('throttle:10,1,social-check');
    Route::post('/accounts/{connection}/disconnect', [SocialController::class, 'disconnect']);
    Route::get('/accounts/{connection}/posts', [SocialController::class, 'remotePosts'])->middleware('throttle:30,1,social-remote');
    Route::get('/accounts/{connection}/media/{media}/comments', [SocialController::class, 'mediaComments'])->middleware('throttle:30,1,social-remote');
    Route::get('/settings/{provider}', [SocialController::class, 'settings'])->whereIn('provider', ['instagram', 'threads']);
    Route::put('/settings/{provider}', [SocialController::class, 'saveSettings'])->whereIn('provider', ['instagram', 'threads']);
    Route::get('/analytics', [SocialController::class, 'analytics']);
    Route::get('/analytics/export', [SocialController::class, 'export'])->middleware('throttle:10,1,social-export');
    Route::post('/analytics/sync', [SocialController::class, 'syncAnalytics'])->middleware('throttle:5,1,social-sync');
    Route::post('/threads/sync', [SocialController::class, 'syncThreads'])->middleware('throttle:5,1,social-sync');

    Route::get('/posts', [SocialPostController::class, 'index']);
    Route::post('/posts', [SocialPostController::class, 'store']);
    Route::post('/posts/bulk-schedule', [SocialPostController::class, 'bulkSchedule']);
    Route::get('/posts/{post}', [SocialPostController::class, 'show']);
    Route::put('/posts/{post}', [SocialPostController::class, 'update']);
    Route::delete('/posts/{post}', [SocialPostController::class, 'destroy']);
    Route::post('/posts/{post}/media', [SocialPostController::class, 'addMedia'])->middleware('throttle:60,1,social-media-upload');
    Route::post('/posts/{post}/media/uploads/{upload}', [SocialPostController::class, 'addVideoChunk'])->where('upload', '[a-f0-9]{26}');
    Route::delete('/posts/{post}/media/{media}', [SocialPostController::class, 'removeMedia']);
    Route::get('/posts/{post}/media/{media}/file', [SocialPostController::class, 'mediaFile']);
    Route::post('/posts/{post}/publish', [SocialPostController::class, 'publish'])->middleware('throttle:20,1,social-publish');
    Route::post('/posts/{post}/schedule', [SocialPostController::class, 'schedule']);
    Route::post('/posts/{post}/unschedule', [SocialPostController::class, 'unschedule']);
    Route::post('/posts/{post}/cancel', [SocialPostController::class, 'cancel']);
    Route::post('/posts/{post}/retry', [SocialPostController::class, 'retry'])->middleware('throttle:20,1,social-publish');
    Route::post('/posts/{post}/duplicate', [SocialPostController::class, 'duplicate']);
    Route::post('/destinations/{destination}/resolve', [SocialPostController::class, 'resolve']);
    Route::get('/calendar', [SocialPostController::class, 'calendar']);
    Route::post('/ai/captions', [SocialPostController::class, 'captions'])->middleware('throttle:10,1,social-ai');

    Route::get('/team', [SocialInboxController::class, 'team']);
    Route::get('/conversations', [SocialInboxController::class, 'conversations']);
    Route::get('/conversations/{conversation}', [SocialInboxController::class, 'conversation']);
    Route::put('/conversations/{conversation}', [SocialInboxController::class, 'updateConversation']);
    Route::get('/conversations/{conversation}/messages', [SocialInboxController::class, 'messages']);
    Route::post('/conversations/{conversation}/messages', [SocialInboxController::class, 'send'])->middleware('throttle:60,1,social-send');
    Route::post('/conversations/{conversation}/read', [SocialInboxController::class, 'read']);
    Route::post('/conversations/{conversation}/takeover', [SocialInboxController::class, 'takeover']);
    Route::post('/conversations/{conversation}/release', [SocialInboxController::class, 'release']);
    Route::post('/conversations/{conversation}/notes', [SocialInboxController::class, 'note']);
    Route::post('/conversations/{conversation}/summarize', [SocialInboxController::class, 'summarize'])->middleware('throttle:10,1,social-ai');
    Route::post('/conversations/{conversation}/suggest', [SocialInboxController::class, 'suggest'])->middleware('throttle:20,1,social-ai');
    Route::post('/conversations/{conversation}/follow-up', [SocialInboxController::class, 'followUp']);

    Route::get('/comments', [SocialInboxController::class, 'comments']);
    Route::put('/comments/{comment}', [SocialInboxController::class, 'updateComment']);
    Route::delete('/comments/{comment}', [SocialInboxController::class, 'deleteComment']);
    Route::post('/comments/{comment}/reply', [SocialInboxController::class, 'replyComment'])->middleware('throttle:60,1,social-send');
    Route::post('/comments/{comment}/private-reply', [SocialInboxController::class, 'privateReply'])->middleware('throttle:60,1,social-send');
    Route::post('/comments/{comment}/hide', [SocialInboxController::class, 'hideComment']);
    Route::post('/comments/{comment}/lead', [SocialInboxController::class, 'commentLead']);
    Route::post('/comments/{comment}/suggest', [SocialInboxController::class, 'suggestComment'])->middleware('throttle:20,1,social-ai');

    Route::get('/lead-forms', [SocialLeadFormController::class, 'index']);
    Route::get('/lead-forms/discover', [SocialLeadFormController::class, 'discover'])->middleware('throttle:10,1,social-remote');
    Route::put('/lead-forms', [SocialLeadFormController::class, 'save']);
    Route::post('/lead-forms/subscribe', [SocialLeadFormController::class, 'subscribe'])->middleware('throttle:10,1,social-remote');
    Route::post('/lead-forms/retry', [SocialLeadFormController::class, 'retry'])->middleware('throttle:5,1,social-sync');

    Route::get('/rules', [SocialInboxController::class, 'rules']);
    Route::post('/rules', [SocialInboxController::class, 'saveRule']);
    Route::put('/rules/{rule}', [SocialInboxController::class, 'saveRule']);
    Route::delete('/rules/{rule}', [SocialInboxController::class, 'deleteRule']);
});
