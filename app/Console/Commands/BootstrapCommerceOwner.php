<?php

namespace App\Console\Commands;

use App\Enums\AdminStatus;
use App\Enums\RoleStatus;
use App\Models\Admin;
use Database\Seeders\AdminPermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class BootstrapCommerceOwner extends Command
{
    protected $signature = 'commerce:bootstrap-owner {email}';

    protected $description = 'Create the first back-office owner interactively; no default credentials';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)
            || Admin::query()->exists()
            || DB::table('users')->where('email', $email)->exists()) {
            $this->error('Invalid email or an existing user/back-office account; nothing was changed.');

            return self::FAILURE;
        }

        if (! $this->confirm('Create the first owner in the configured database?')) {
            return self::FAILURE;
        }

        $password = $this->secret('Owner password (at least 16 characters)');
        if (! is_string($password) || strlen($password) < 16
            || $password !== $this->secret('Confirm owner password')) {
            $this->error('Passwords must match and be at least 16 characters.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $password) {
            // Run this command only from the authenticated release console, once.
            if (Admin::query()->exists() || DB::table('users')->where('email', $email)->exists()) {
                throw new \RuntimeException('Owner already exists; refusing overwrite.');
            }

            (new AdminPermissionSeeder)->run();
            $admin = new Admin;
            $admin->forceFill([
                'uuid' => (string) Str::uuid(),
                'first_name' => 'Store',
                'last_name' => 'Owner',
                'email' => $email,
                'password' => Hash::make($password),
                'status' => AdminStatus::ACTIVE->value,
                'role' => RoleStatus::ADMIN->value,
                'slug' => 'owner-'.Str::lower(Str::random(12)),
            ])->save();
            $admin->assignRole(Role::findByName(AdminPermissionSeeder::SUPER_ADMIN, AdminPermissionSeeder::GUARD));
        });

        $this->info('Owner created. Complete the mandatory two-factor setup at first login.');

        return self::SUCCESS;
    }
}
