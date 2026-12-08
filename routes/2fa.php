<?php

use App\Http\Controllers\Admin\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;

// Included inside the `admin.` / `admin` prefix group (routes/admin.php).
// Every 2FA route requires an authenticated back-office session.
Route::middleware(['auth:admin'])->group(function () {
    // Challenge after password login (session not yet 2FA-verified)
    Route::get('/2fa', [TwoFactorAuthenticationController::class, 'index'])->name('2fa.index');
    Route::post('/2fa/verify', [TwoFactorAuthenticationController::class, 'verify'])
        ->middleware('throttle:5,1,2fa-verify')
        ->name('2fa.verify');
    Route::get('/2fa/recovery', [TwoFactorAuthenticationController::class, 'recovery'])->name('2fa.recovery');
    Route::post('/2fa/verify-recovery', [TwoFactorAuthenticationController::class, 'verifyWithRecoveryCode'])
        ->middleware('throttle:5,1,2fa-recovery')
        ->name('2fa.verify-recovery');

    // First-time setup (allowed before 2FA exists; refused once confirmed)
    Route::get('/2fa/enable', [TwoFactorAuthenticationController::class, 'enable'])->name('2fa.enable');
    Route::post('/2fa/confirm', [TwoFactorAuthenticationController::class, 'confirm'])
        ->middleware('throttle:5,1,2fa-confirm')
        ->name('2fa.confirm');

    // Sensitive management: requires a 2FA-verified session + password + OTP
    Route::middleware(['2fa', 'throttle:5,1,2fa-manage'])->group(function () {
        Route::post('/2fa/disable', [TwoFactorAuthenticationController::class, 'disable'])->name('2fa.disable');
        Route::post('/2fa/recovery-codes', [TwoFactorAuthenticationController::class, 'regenerateRecoveryCodes'])->name('2fa.recovery-codes');
    });
});
