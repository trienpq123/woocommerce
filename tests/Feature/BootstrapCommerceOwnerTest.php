<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapCommerceOwnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_owner_bootstrap_requires_interactive_password_and_refuses_another(): void
    {
        $password = 'synthetic-only-test-password';
        $this->artisan('commerce:bootstrap-owner', ['email' => 'owner@example.test'])
            ->expectsConfirmation('Create the first owner in the configured database?', 'yes')
            ->expectsQuestion('Owner password (at least 16 characters)', $password)
            ->expectsQuestion('Confirm owner password', $password)
            ->assertSuccessful();

        $owner = Admin::query()->where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue(Hash::check($password, $owner->password));
        $this->assertTrue($owner->hasRole('super-admin'));
        $this->artisan('commerce:bootstrap-owner', ['email' => 'another@example.test'])
            ->assertFailed();
        $this->assertSame(1, Admin::query()->count());
    }
}
