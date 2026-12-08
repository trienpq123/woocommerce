<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        $admin = Admin::where('email', 'admin@example.com')->first();

        if (! $admin) {
            Admin::create([
                'first_name' => 'Admin',
                'last_name'  => 'System',
                'email'      => 'admin@example.com',
                'password'   => bcrypt('password'),
                'role'       => 'admin',
                'status'     => 1,
                'slug'       => 'admin-system',
                'uuid'       => Str::uuid(),
            ]);
        }

        // Seed test user for frontend login
        $user = \App\Models\User::where('email', 'test@example.com')->first();
        if (! $user) {
            \App\Models\User::create([
                'first_name'        => 'Test',
                'last_name'         => 'User',
                'email'             => 'test@example.com',
                'phone'             => '0912345678',
                'password'          => bcrypt('password'),
                'role'              => 'customer',
                'status'            => 1,
                'slug'              => 'test-user',
                'uuid'              => Str::uuid(),
                'email_verified_at' => now(),
            ]);
        }

        // T13: grant super-admin to admin@example.com (idempotent).
        $this->call(AdminPermissionSeeder::class);
    }
}
