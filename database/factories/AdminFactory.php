<?php

namespace Database\Factories;

use App\Enums\AdminStatus;
use App\Enums\RoleStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Admin>
 */
class AdminFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => \Illuminate\Support\Str::uuid(),
            'first_name' => 'Tcode',
            'last_name' => 'Admin',
            'email' => 't.code@gmail.com',
            'password' => Hash::make('abc123!@#'),
            'status' => AdminStatus::ACTIVE->value,
            'role' => RoleStatus::ADMIN->value,
            'slug' => 'tcode-admin',
        ];
    }
}
