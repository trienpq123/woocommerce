<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'check.token.expiry', 'throttle:60,1']);

// products
Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('api.products.index');
});

// Route login
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,api-login')->name('api.login');

Route::prefix('v1')->middleware(['auth:sanctum', 'check.token.expiry', 'throttle:60,1'])->group(function () {
    Route::resource('products', ProductController::class)->only(['index']);
});
