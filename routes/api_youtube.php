<?php

use App\Http\Controllers\Api\V1\YouTubeController;
use Illuminate\Support\Facades\Route;

Route::get('/youtube/callback', [YouTubeController::class, 'callback'])->middleware(['throttle:20,1', 'web']);
Route::prefix('/businesses/{business}/youtube')->middleware(['auth:sanctum', 'tenant', 'throttle:30,1'])->group(function () {
    Route::get('/', [YouTubeController::class, 'overview']);
    Route::post('/connect', [YouTubeController::class, 'connect']);
    Route::post('/disconnect', [YouTubeController::class, 'disconnect']);
    Route::post('/posts', [YouTubeController::class, 'store']);
    Route::post('/posts/{post}/retry', [YouTubeController::class, 'retry']);
});
