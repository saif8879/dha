<?php

use App\Http\Controllers\PublicMediaController;
use Illuminate\Support\Facades\Route;

Route::get('/storage/{path}', PublicMediaController::class)->where('path', '.*')->name('public-media');
