<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Show the application's login form.
     *
     * @return \Illuminate\View\View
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
            $session_token = Str::random(60);

            Auth::guard('admin')->user()->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
                'session_token' => $session_token,
                'failed_attempts' => 0,
            ]);

            if (Auth::loginUsingId(Auth::guard('admin')->user()->id)) {
                Auth::logoutOtherDevices($request->password);
            }

            Session::put('encrypted_session', encrypt([
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'token' => $session_token,
            ]));

            return redirect()->intended(route('admin.dashboard'));
        } catch (ValidationException $e) {
            \Log::warning('Login Failed', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'email' => $request->email,
                'error' => $e->errors(),
            ]);
            throw $e;
        }
    }

    /**
     * Log the user out of the application.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login', ['locale' => app()->getLocale()]);
    }
}
