<?php

use Database\Seeders\AdminPermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * T13 / SEC-10: data migration so that `php artisan migrate` on deploy creates
 * the admin permission catalog and keeps existing back-office accounts working
 * (users.role = admin -> super-admin, users.role = staff -> staff).
 * The seeder is idempotent; it can also be run on its own:
 *   php artisan db:seed --class=AdminPermissionSeeder
 */
return new class extends Migration
{
    public function up(): void
    {
        (new AdminPermissionSeeder)->run();
    }

    public function down(): void
    {
        // Intentionally left as no-op: removing permissions/roles could lock
        // administrators out or drop assignments made from the admin UI.
    }
};
