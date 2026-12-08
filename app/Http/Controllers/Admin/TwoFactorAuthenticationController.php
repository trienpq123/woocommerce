<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TwoFactorMiddleware;
use App\Models\Admin;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use Throwable;

class TwoFactorAuthenticationController extends Controller
{
    /**
     * Trang nhập OTP sau khi đăng nhập bằng mật khẩu.
     */
    public function index(Request $request)
    {
        $user = $this->admin();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.2fa.enable');
        }

        if (TwoFactorMiddleware::isVerified($request, $user->getAuthIdentifier())) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.2fa.verify');
    }

    /**
     * Trang nhập recovery code.
     */
    public function recovery(Request $request)
    {
        $user = $this->admin();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.2fa.enable');
        }

        return view('admin.auth.2fa.recovery');
    }

    /**
     * Xác thực mã OTP.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'one_time_password' => ['required', 'string', 'digits:6'],
        ]);

        $user = $this->admin();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.2fa.enable');
        }

        if (! $this->verifyOtp($user, $request->input('one_time_password'))) {
            throw ValidationException::withMessages([
                'one_time_password' => [__('admin.2fa.invalid_otp')],
            ]);
        }

        $this->completeTwoFactorLogin($request, $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Xác thực bằng recovery code (dùng một lần).
     */
    public function verifyWithRecoveryCode(Request $request)
    {
        $request->validate([
            'recovery_code' => ['required', 'string', 'max:64'],
        ]);

        $user = $this->admin();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.2fa.enable');
        }

        if (! $user->validateRecoveryCode((string) $request->input('recovery_code'))) {
            throw ValidationException::withMessages([
                'recovery_code' => [__('admin.2fa.invalid_recovery_code')],
            ]);
        }

        $this->completeTwoFactorLogin($request, $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Bắt đầu thiết lập 2FA. Không bao giờ trả lại secret của 2FA đã kích hoạt.
     */
    public function enable(Request $request)
    {
        $user = $this->admin();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.profile.index')
                ->with('error', 'Xác thực 2 lớp đã được bật. Hãy tắt trước khi thiết lập lại.');
        }

        $google2fa = new Google2FA;

        // Each visit issues a fresh pending secret; it only becomes active after confirm().
        $user->google2fa_secret = $google2fa->generateSecretKey(32);
        $user->two_factor_confirmed = false;
        $user->two_factor_enabled = false;
        $user->save();

        $recoveryCodes = $user->generateRecoveryCodes();

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $user->google2fa_secret
        );

        $writer = new Writer(new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd));
        $qrCodeImage = base64_encode($writer->writeString($qrCodeUrl));

        return response()
            ->view('admin.auth.2fa.setup', [
                'qrCodeUrl' => 'data:image/svg+xml;base64,'.$qrCodeImage,
                'secret' => $user->google2fa_secret,
                'recoveryCodes' => $recoveryCodes,
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Xác nhận OTP đầu tiên để kích hoạt 2FA.
     */
    public function confirm(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $user = $this->admin();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.profile.index');
        }

        if (empty($user->google2fa_secret)) {
            return redirect()->route('admin.2fa.enable');
        }

        if (! $this->verifyOtp($user, $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => [__('admin.2fa.invalid_confirmation_code')],
            ]);
        }

        $user->two_factor_confirmed = true;
        $user->two_factor_enabled = true;
        $user->save();

        $this->completeTwoFactorLogin($request, $user);

        toastr()->success(__('admin.2fa.enabled_successfully'));

        return redirect()->route('admin.profile.index');
    }

    /**
     * Tắt 2FA: cần phiên đã qua 2FA + mật khẩu hiện tại + OTP.
     * Vì 2FA là bắt buộc, admin sẽ được chuyển sang thiết lập lại ngay.
     */
    public function disable(Request $request)
    {
        $user = $this->admin();
        $this->ensureReauthenticated($request, $user);

        $user->disableTwoFactor();
        Cache::forget($this->otpCacheKey($user));
        TwoFactorMiddleware::forget($request);

        return redirect()->route('admin.2fa.enable')
            ->with('success', __('admin.2fa.disabled_successfully'));
    }

    /**
     * Tạo lại recovery codes (POST): cần phiên đã qua 2FA + mật khẩu hiện tại + OTP.
     */
    public function regenerateRecoveryCodes(Request $request)
    {
        $user = $this->admin();
        $this->ensureReauthenticated($request, $user);

        $recoveryCodes = $user->generateRecoveryCodes();

        return response()
            ->view('admin.auth.2fa.recovery-codes', ['recoveryCodes' => $recoveryCodes])
            ->header('Cache-Control', 'no-store, private');
    }

    protected function admin(): Admin
    {
        /** @var Admin $user */
        $user = Auth::guard('admin')->user();

        abort_unless($user instanceof Admin, 403);

        return $user;
    }

    /**
     * @throws ValidationException
     */
    protected function ensureReauthenticated(Request $request, Admin $user): void
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'one_time_password' => ['required', 'string', 'digits:6'],
        ]);

        if (! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Mật khẩu hiện tại không đúng.'],
            ]);
        }

        if (! $this->verifyOtp($user, $request->input('one_time_password'))) {
            throw ValidationException::withMessages([
                'one_time_password' => [__('admin.2fa.invalid_otp')],
            ]);
        }
    }

    /**
     * Verify a TOTP and reject replay of an already-used code.
     */
    protected function verifyOtp(Admin $user, mixed $code): bool
    {
        if (! is_string($code) || empty($user->google2fa_secret)) {
            return false;
        }

        try {
            $timestamp = (new Google2FA)->verifyKeyNewer(
                $user->google2fa_secret,
                $code,
                (int) Cache::get($this->otpCacheKey($user), 0),
                (int) config('google2fa.window', 1)
            );
        } catch (Throwable) {
            return false;
        }

        if ($timestamp === false) {
            return false;
        }

        Cache::put($this->otpCacheKey($user), $timestamp, now()->addMinutes(10));

        return true;
    }

    protected function otpCacheKey(Admin $user): string
    {
        return 'admin-2fa-last-ts:'.$user->getAuthIdentifier();
    }

    protected function completeTwoFactorLogin(Request $request, Admin $user): void
    {
        $request->session()->regenerate();
        TwoFactorMiddleware::markVerified($request, $user->getAuthIdentifier());
    }
}
