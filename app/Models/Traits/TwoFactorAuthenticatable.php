<?php

namespace App\Models\Traits;

use Illuminate\Support\Str;

trait TwoFactorAuthenticatable
{
    /**
     * Kiểm tra xem người dùng đã bật 2FA chưa
     */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed && $this->two_factor_enabled;
    }

    /**
     * Lấy recovery codes của người dùng
     */
    public function getRecoveryCodes(): array
    {
        return $this->two_factor_recovery_codes ? json_decode($this->two_factor_recovery_codes, true) : [];
    }

    /**
     * Tạo recovery codes mới
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $recoveryCodes = [];

        for ($i = 0; $i < $count; $i++) {
            $recoveryCodes[] = Str::random(10);
        }

        $this->two_factor_recovery_codes = json_encode($recoveryCodes);
        $this->save();

        return $recoveryCodes;
    }

    /**
     * Xác thực recovery code
     */
    public function validateRecoveryCode(string $code): bool
    {
        $recoveryCodes = $this->getRecoveryCodes();

        $position = array_search($code, $recoveryCodes);

        if ($position !== false) {
            array_splice($recoveryCodes, $position, 1);
            $this->two_factor_recovery_codes = json_encode($recoveryCodes);
            $this->save();

            return true;
        }

        return false;
    }

    /**
     * Bật 2FA cho người dùng
     */
    public function enableTwoFactor(string $secret): void
    {
        $this->google2fa_secret = $secret;
        $this->two_factor_confirmed = true;
        $this->two_factor_enabled = true;
        $this->save();
    }

    /**
     * Tắt 2FA cho người dùng
     */
    public function disableTwoFactor(): void
    {
        $this->google2fa_secret = null;
        $this->two_factor_confirmed = false;
        $this->two_factor_enabled = false;
        $this->two_factor_recovery_codes = null;
        $this->save();
    }
}
