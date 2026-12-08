<?php

namespace App\Models\Traits;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Two-factor helpers for back-office accounts.
 *
 * Recovery codes are stored as a JSON array of bcrypt hashes; the plain
 * values are only returned once, right after they are generated.
 */
trait TwoFactorAuthenticatable
{
    /**
     * 2FA is active only when a secret exists and has been confirmed by an OTP.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return ! empty($this->google2fa_secret)
            && (bool) $this->two_factor_confirmed
            && (bool) $this->two_factor_enabled;
    }

    /**
     * Stored (hashed) recovery codes.
     *
     * @return list<string>
     */
    public function getRecoveryCodes(): array
    {
        $codes = $this->two_factor_recovery_codes
            ? json_decode($this->two_factor_recovery_codes, true)
            : [];

        return is_array($codes) ? array_values(array_filter($codes, 'is_string')) : [];
    }

    /**
     * Generate new recovery codes, persist their hashes and return the plain values.
     *
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];

        for ($i = 0; $i < $count; $i++) {
            $plain[] = Str::random(10);
        }

        $this->two_factor_recovery_codes = json_encode(array_map(
            fn (string $code) => Hash::make($code),
            $plain
        ));
        $this->save();

        return $plain;
    }

    /**
     * Check a recovery code and consume it (single use).
     * Accepts legacy plaintext entries with a constant-time strict comparison.
     */
    public function validateRecoveryCode(string $code): bool
    {
        $code = trim($code);

        if ($code === '') {
            return false;
        }

        $codes = $this->getRecoveryCodes();

        foreach ($codes as $index => $stored) {
            if (static::recoveryCodeMatches($code, $stored)) {
                unset($codes[$index]);
                $this->two_factor_recovery_codes = json_encode(array_values($codes));
                $this->save();

                return true;
            }
        }

        return false;
    }

    protected static function recoveryCodeMatches(string $code, string $stored): bool
    {
        if (static::isHashedRecoveryCode($stored)) {
            return Hash::check($code, $stored);
        }

        return hash_equals($stored, $code);
    }

    public static function isHashedRecoveryCode(string $stored): bool
    {
        return Str::startsWith($stored, ['$2y$', '$2a$', '$2b$', '$argon2i$', '$argon2id$']);
    }

    /**
     * Turn 2FA on (secret already verified by the caller).
     */
    public function enableTwoFactor(string $secret): void
    {
        $this->google2fa_secret = $secret;
        $this->two_factor_confirmed = true;
        $this->two_factor_enabled = true;
        $this->save();
    }

    /**
     * Turn 2FA off and drop every secret.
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
