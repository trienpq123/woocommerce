<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // set ip address
        $this->withHeaders([
            'X-Forwarded-For' => ' address ',
        ]);
        // set ip address
        $this->withHeaders([
            'X-Forwarded-For' => '4.4.4.4',
        ]);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('admin.login'));
        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 't.code@gmail.com',
            'password' => 'password',
            'role' => RoleStatus::ADMIN->value,
        ]);

        try {
            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);
            $this->assertAuthenticated();
        } catch (\Throwable $th) {
            $this->assertTrue(false, $th->getMessage());
        }

        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_login_after_user_login_five_attempts()
    {
        $user = User::factory()->create();
        $credentials = [
            'email' => $user->email,
            'password' => 'test',
        ];

        // Logine 5 times
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('admin.login'), $credentials);
            $response->assertStatus(302);

            $this->assertGuest();
        }

        $response = $this->post(route('admin.login'), $credentials);
        $response->assertStatus(429);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
