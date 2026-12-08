<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = Admin::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'password' => bcrypt('password'),
                'status' => 1,
                'role' => 'admin',
            ]
        );

        // T13: grant super-admin to admin@example.com (idempotent).
        $this->call(AdminPermissionSeeder::class);
    }
}
