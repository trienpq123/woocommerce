<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * SEC-04: recovery codes used to be stored as plaintext JSON.
 * Re-store every existing plaintext code as a bcrypt hash. Codes that are
 * already hashed are left untouched, so the migration is idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNotNull('two_factor_recovery_codes')
            ->orderBy('id')
            ->select(['id', 'two_factor_recovery_codes'])
            ->chunkById(100, function ($users) {
                foreach ($users as $user) {
                    $codes = json_decode((string) $user->two_factor_recovery_codes, true);

                    if (! is_array($codes)) {
                        DB::table('users')->where('id', $user->id)->update(['two_factor_recovery_codes' => null]);

                        continue;
                    }

                    $hashed = [];
                    foreach ($codes as $code) {
                        if (! is_string($code) || $code === '') {
                            continue;
                        }
                        $hashed[] = Str::startsWith($code, ['$2y$', '$2a$', '$2b$', '$argon2i$', '$argon2id$'])
                            ? $code
                            : Hash::make($code);
                    }

                    DB::table('users')->where('id', $user->id)->update([
                        'two_factor_recovery_codes' => json_encode($hashed),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Hashing is one-way; nothing to restore.
    }
};
