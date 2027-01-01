<?php

use App\Http\Controllers\PublicMediaController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/admin.php';
require __DIR__.'/auth.php';
require __DIR__.'/user.php';

// Object storage redirects for the dedicated public-media disk; local storage remains unchanged.
Route::get('/storage/{path}', PublicMediaController::class)->where('path', '.*')->name('storage.public');
