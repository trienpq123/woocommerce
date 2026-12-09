<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Back-office 2FA gate (SEC-09).
 *
 * - Admin without a confirmed 2FA secret is forced to the setup page.
 * - Admin with 2FA must have verified an OTP / recovery code in this session.
 */
class TwoFactorMiddleware
{
    public const SESSION_KEY = 'google2fa.authenticated';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return redirect()->route('admin.login', ['locale' => app()->getLocale()]);
        }

        if (! $user->hasTwoFactorEnabled()) {
            session()->flash('warning', 'Vui lòng thiết lập xác thực 2 lớp (2FA) trước khi tiếp tục.');

            return redirect()->route('admin.2fa.enable');
        }

        if (static::isVerified($request, $user->getAuthIdentifier())) {
            return $next($request);
        }

        session()->flash('warning', 'Vui lòng xác thực 2FA để tiếp tục.');

        return redirect()->route('admin.2fa.index');
    }

    /**
     * Mark the current session as 2FA-verified for the given admin id.
     */
    public static function markVerified(Request $request, int|string $userId): void
    {
        $request->session()->put(self::SESSION_KEY, (string) $userId);
    }

    public static function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public static function isVerified(Request $request, int|string $userId): bool
    {
        $value = $request->session()->get(self::SESSION_KEY);

        return is_string($value) && hash_equals($value, (string) $userId);
    }
}
