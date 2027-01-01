<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TwoFactorMiddleware;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Show the application's login form.
     *
     * @return View
     */
    public function showLoginForm()
    {
        // get locale
        $locales = config('app.supported_locales');

        return view('admin.pages.auth.login', compact('locales'));
    }

    public function login(LoginRequest $request)
    {
        try {
            $request->authenticate();

            // Prevent session fixation and drop any 2FA flag from a previous session.
            $request->session()->regenerate();
            TwoFactorMiddleware::forget($request);

            $session_token = Str::random(60);
            $admin = Auth::guard('admin')->user();

            $admin->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
                'session_token' => $session_token,
                'failed_attempts' => 0,
            ]);

            // Admin sessions only live on the `admin` guard; do not also log the
            // account into the storefront `web` guard.
            Auth::guard('admin')->logoutOtherDevices($request->input('password'));

            Session::put('encrypted_session', encrypt([
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'token' => $session_token,
            ]));

            return redirect()->intended(route('admin.dashboard'));
        } catch (ValidationException $e) {
            \Log::warning('Admin login failed', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'email' => (string) $request->input('email'),
            ]);
            throw $e;
        }
    }

    /**
     * Log the user out of the application.
     *
     * @return RedirectResponse
     */
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login', ['locale' => app()->getLocale()]);
    }
}
