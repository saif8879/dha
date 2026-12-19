<?php

use App\Http\Controllers\Web\AppLinkController;
use Illuminate\Support\Facades\Route;

// Android App Links verification for https://<host>/open/... (apps and certificates: ANDROID_APP_LINKS).
Route::get('/.well-known/assetlinks.json', [AppLinkController::class, 'assetLinks'])->name('well-known.assetlinks');
