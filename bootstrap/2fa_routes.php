<?php

// File này được sử dụng để đăng ký routes 2FA
// Cần được include trong bootstrap/app.php hoặc một file tương tự

use App\Http\Controllers\Admin\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;

// 2FA Routes
// Route::middleware('web')->group(function () {
// Routes không yêu cầu xác thực
Route::get('/2fa', [TwoFactorAuthenticationController::class, 'index'])->name('2fa.index');
Route::post('/2fa/verify', [TwoFactorAuthenticationController::class, 'verify'])->name('2fa.verify');
Route::get('/2fa/recovery', function () {
    return view('admin.auth.2fa.recovery');
})->name('2fa.recovery');
Route::post('/2fa/verify-recovery', [TwoFactorAuthenticationController::class, 'verifyWithRecoveryCode'])->name('2fa.verify-recovery');

// Routes yêu cầu xác thực
Route::middleware(['auth:admin'])->group(function () {
    Route::get('/2fa/enable', [TwoFactorAuthenticationController::class, 'enable'])->name('2fa.enable');
    Route::post('/2fa/confirm', [TwoFactorAuthenticationController::class, 'confirm'])->name('2fa.confirm');
    Route::post('/2fa/disable', [TwoFactorAuthenticationController::class, 'disable'])->name('2fa.disable');
    Route::get('/2fa/recovery-codes', [TwoFactorAuthenticationController::class, 'regenerateRecoveryCodes'])->name('2fa.recovery-codes');
});

// });
