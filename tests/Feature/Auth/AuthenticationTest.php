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

    /**
     * Hợp đồng T01: login storefront là POST /login (loginPost), field email_phone.
     *
     * @see T01 ARCH-17
     */
    public function test_storefront_login_screen_can_be_rendered(): void
    {
        $this->get(route('login'))->assertStatus(200);
    }

    public function test_users_can_authenticate_with_email_on_storefront(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.com',
            'role' => RoleStatus::CUSTOMER->value,
        ]);

        $response = $this->post(route('loginPost'), [
            'email_phone' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('index'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create(['role' => RoleStatus::CUSTOMER->value]);

        $this->post(route('loginPost'), [
            'email_phone' => $user->email,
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
        $user = User::factory()->create(['role' => RoleStatus::CUSTOMER->value]);

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('index'));
    }
}
