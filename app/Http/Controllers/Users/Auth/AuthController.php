<?php

namespace App\Http\Controllers\Users\Auth;

use App\Enums\AdminStatus;
use App\Enums\RoleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        return view('users.auth.login');
    }

    /** Max failed storefront login attempts per (account, IP) before lockout. */
    protected const LOGIN_MAX_ATTEMPTS = 5;

    protected const LOGIN_DECAY_SECONDS = 60;

    public function postLogin(LoginRequest $request)
    {
        $emailPhone = trim((string) $request->input('email_phone'));
        $password = (string) $request->input('password');
        $throttleKey = $this->loginThrottleKey($request, $emailPhone);

        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return redirect()->back()->withInput($request->except('password'))
                ->with('error', "Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau {$seconds} giây.");
        }

        // Check if input is email or phone
        $field = filter_var($emailPhone, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if (! Auth::attempt([$field => $emailPhone, 'password' => $password], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

            // Same message whether or not the account exists (SEC-16).
            return redirect()->back()->withInput($request->except('password'))
                ->with('error', 'Email/SĐT hoặc mật khẩu không chính xác');
        }

        $user = Auth::user();

        if ($user->status === AdminStatus::INACTIVE) {
            Auth::logout();
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

            return redirect()->back()->withInput($request->except('password'))
                ->with('error', 'Tài khoản đã bị khóa');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        // Redirect về trang được yêu cầu (từ modal hoặc intended), chỉ trong nội bộ site
        $redirectTo = $this->safeRedirectTarget($request, $request->input('redirect_to'))
            ?? $this->safeRedirectTarget($request, session('redirect_after_login'));
        session()->forget('redirect_after_login');

        return redirect()->to($redirectTo ?? route('index'));
    }

    protected function loginThrottleKey(Request $request, string $login): string
    {
        return 'storefront-login:'.Str::transliterate(Str::lower($login)).'|'.$request->ip();
    }

    /**
     * Only allow redirects to a path on this site (SEC-21).
     * Accepts "/path?query" or an absolute URL on the current host and returns
     * a relative path; anything else (other hosts, "//host", "javascript:") is null.
     */
    protected function safeRedirectTarget(Request $request, mixed $target): ?string
    {
        if (! is_string($target) || $target === '' || strlen($target) > 2048) {
            return null;
        }

        // Reject control chars and backslashes (browsers treat "\" like "/").
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $target)) {
            return null;
        }

        $parts = parse_url($target);

        if ($parts === false) {
            return null;
        }

        if (isset($parts['scheme']) || isset($parts['host'])) {
            $scheme = strtolower($parts['scheme'] ?? '');
            $host = strtolower($parts['host'] ?? '');

            if (! in_array($scheme, ['http', 'https'], true)
                || $host !== strtolower($request->getHost())
                || isset($parts['user']) || isset($parts['pass'])) {
                return null;
            }
        } elseif (! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return null;
        }

        $path = $parts['path'] ?? '/';

        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        return $path
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        return redirect()->route('index');
    }

    // post register
    public function register(Request $request)
    {
        return view('users.auth.register');
    }

    public function postRegister(Request $request)
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed'],
        ]);

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password,
            'role' => RoleStatus::CUSTOMER,
        ]);

        $user->sendEmailVerificationNotification();

        Auth::login($user);

        // Redirect về trang được yêu cầu sau khi đăng ký (chỉ path nội bộ)
        $request->session()->regenerate();
        $redirectTo = $this->safeRedirectTarget($request, $request->input('redirect_to'));

        return redirect()->to($redirectTo ?? route('index'))
            ->with('success', 'Đăng ký thành công');
    }
}
