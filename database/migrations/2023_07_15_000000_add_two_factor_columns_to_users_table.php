<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migration.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Chỉ thêm các cột nếu chưa tồn tại
            if (! Schema::hasColumn('users', 'two_factor_confirmed')) {
                $table->boolean('two_factor_confirmed')->default(false);
            }

            if (! Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false);
            }

            if (! Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                $table->text('two_factor_recovery_codes')->nullable();
            }

            // Cột google2fa_secret đã được thêm trong migration trước đó
            // (2025_05_10_154934_add_column_google2fa_secret_to_table_users.php)
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_confirmed',
                'two_factor_enabled',
                'two_factor_recovery_codes',
            ]);
            // Không xóa cột google2fa_secret vì nó được tạo trong migration khác
        });
    }
};
