<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use PragmaRX\Google2FALaravel\Support\Authenticator;

class TwoFactorAuthenticationController extends Controller
{
    /**
     * Hiển thị trang xác thực 2FA
     */
    public function index()
    {
        return view('admin.auth.2fa.verify');
    }

    /**
     * Xác thực mã OTP
     */
    public function verify(Request $request)
    {
        $user = Auth::guard('admin')->user();
        $request->validate([
            'one_time_password' => 'required|numeric|digits:6',
        ]);
        $authenticator = app(Authenticator::class)->boot($request);
        if ($authenticator->verifyGoogle2FA($user->google2fa_secret, $request->one_time_password)) {
            // Đánh dấu người dùng đã xác thực 2FA
            session()->put('google2fa.authenticated', true);

            // Chuyển hướng đến trang đích sau khi xác thực thành công
            return redirect()->intended(route('admin.dashboard'));
        }

        throw ValidationException::withMessages([
            'one_time_password' => [__('admin.2fa.invalid_otp')],
        ]);
    }

    /**
     * Bật 2FA cho người dùng
     */
    public function enable(Request $request)
    {
        $user = Auth::user();
        $google2fa = new Google2FA;
        // Create a new secret key if it doesn't exist for the user
        if (empty($user->google2fa_secret)) {
            $user->google2fa_secret = $google2fa->generateSecretKey();
            $user->save();
        }

        // Create URL for the QR code
        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $user->google2fa_secret
        );

        // Create QR code image
        $writer = new \BaconQrCode\Writer(
            new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd
            )
        );
        $qrCodeImage = base64_encode($writer->writeString($qrCodeUrl));

        // Create recovery codes
        if (empty($user->two_factor_recovery_codes)) {
            $recoveryCodes = $this->generateRecoveryCodes();
            $user->two_factor_recovery_codes = json_encode($recoveryCodes);
            $user->save();
        } else {
            $recoveryCodes = json_decode($user->two_factor_recovery_codes, true);
        }

        return view('admin.auth.2fa.setup', [
            'qrCodeUrl' => 'data:image/svg+xml;base64,'.$qrCodeImage,
            'secret' => $user->google2fa_secret,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }

    /**
     * Xác nhận và hoàn tất việc bật 2FA
     */
    public function confirm(Request $request)
    {
        $request->validate([
            'code' => 'required|numeric|digits:6',
        ]);

        $user = Auth::user();
        $google2fa = new Google2FA;

        // Xác thực mã OTP
        $valid = $google2fa->verifyKey($user->google2fa_secret, $request->code);

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => [__('admin.2fa.invalid_confirmation_code')],
            ]);
        }

        // Đánh dấu 2FA đã được xác nhận
        $user->two_factor_confirmed = true;
        $user->two_factor_enabled = true;
        $user->save();

        toastr()->success(__('admin.2fa.enabled_successfully'));

        return redirect()->route('admin.profile.index');
    }

    /**
     * Vô hiệu hóa 2FA
     */
    public function disable(Request $request)
    {

        $user = Auth::user();

        // Vô hiệu hóa 2FA
        $user->two_factor_confirmed = false;
        $user->two_factor_enabled = false;
        $user->google2fa_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->save();

        return redirect()->route('admin.profile.index')
            ->with('success', __('admin.2fa.disabled_successfully'));
    }

    /**
     * Tạo lại recovery codes
     */
    public function regenerateRecoveryCodes()
    {
        $user = Auth::user();

        // Kiểm tra xem 2FA đã được bật chưa
        if (! $user->two_factor_confirmed) {
            return redirect()->route('admin.profile.index')
                ->with('error', __('admin.2fa.not_enabled'));
        }

        // Tạo recovery codes mới
        $recoveryCodes = $this->generateRecoveryCodes();
        $user->two_factor_recovery_codes = json_encode($recoveryCodes);
        $user->save();

        return view('admin.auth.2fa.recovery-codes', [
            'recoveryCodes' => $recoveryCodes,
        ]);
    }

    /**
     * Xác thực bằng recovery code
     */
    public function verifyWithRecoveryCode(Request $request)
    {
        $request->validate([
            'recovery_code' => 'required',
        ]);

        $user = Auth::user();
        $recoveryCode = $request->recovery_code;
        $recoveryCodes = json_decode($user->two_factor_recovery_codes, true);

        // Kiểm tra recovery code
        if (in_array($recoveryCode, $recoveryCodes)) {
            // Xóa recovery code đã sử dụng
            $recoveryCodes = array_diff($recoveryCodes, [$recoveryCode]);
            $user->two_factor_recovery_codes = json_encode($recoveryCodes);
            $user->save();

            // Đánh dấu người dùng đã xác thực 2FA
            session()->put('google2fa.authenticated', true);

            return redirect()->intended(route('admin.dashboard'));
        }

        throw ValidationException::withMessages([
            'recovery_code' => [__('admin.2fa.invalid_recovery_code')],
        ]);
    }

    /**
     * Tạo recovery codes
     */
    protected function generateRecoveryCodes($count = 8)
    {
        $recoveryCodes = [];

        for ($i = 0; $i < $count; $i++) {
            $recoveryCodes[] = Str::random(10);
        }

        return $recoveryCodes;
    }
}
