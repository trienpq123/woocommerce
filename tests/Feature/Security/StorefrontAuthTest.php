<?php

namespace Tests\Feature\Security;

use App\Enums\AdminStatus;
use App\Enums\RoleStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * T02: SEC-16 (throttle + generic error) and SEC-21 (open redirect).
 */
class StorefrontAuthTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Secret#12345';

    private function customer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'buyer@example.com',
            'password' => Hash::make(self::PASSWORD),
            'role' => RoleStatus::CUSTOMER->value,
            'status' => AdminStatus::ACTIVE->value,
        ], $attributes));
    }

    private function login(array $data)
    {
        return $this->from('/login')->post('/login', $data);
    }

    public function test_valid_login_works(): void
    {
        $user = $this->customer();

        $this->login(['email_phone' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect(route('index'));

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_unknown_account_and_wrong_password_share_one_message(): void
    {
        $this->customer();

        $unknown = $this->login(['email_phone' => 'nobody@example.com', 'password' => 'whatever123'])
            ->assertSessionHas('error')->getSession()->get('error');

        $this->flushSession();

        $wrong = $this->login(['email_phone' => 'buyer@example.com', 'password' => 'whatever123'])
            ->assertSessionHas('error')->getSession()->get('error');

        $this->assertSame($unknown, $wrong);
        $this->assertStringNotContainsString('không tồn tại', $unknown);
        $this->assertGuest('web');
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = $this->customer();

        for ($i = 0; $i < 5; $i++) {
            $this->login(['email_phone' => $user->email, 'password' => 'wrong-pass'])
                ->assertSessionHas('error', 'Email/SĐT hoặc mật khẩu không chính xác');
        }

        // 6th attempt: locked out, even with the right password.
        $this->login(['email_phone' => $user->email, 'password' => self::PASSWORD])
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'quá nhiều lần'));

        $this->assertGuest('web');
    }

    public function test_throttle_also_applies_to_unknown_accounts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login(['email_phone' => 'ghost@example.com', 'password' => 'wrong-pass']);
        }

        $this->login(['email_phone' => 'ghost@example.com', 'password' => 'wrong-pass'])
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'quá nhiều lần'));
    }

    public function test_inactive_account_cannot_login(): void
    {
        $user = $this->customer(['status' => AdminStatus::INACTIVE->value]);

        $this->login(['email_phone' => $user->email, 'password' => self::PASSWORD])
            ->assertSessionHas('error');

        $this->assertGuest('web');
    }

    public static function externalTargets(): array
    {
        return [
            'absolute other host' => ['https://evil.example/phish'],
            'protocol relative' => ['//evil.example/phish'],
            'backslash trick' => ['/\\evil.example'],
            'javascript scheme' => ['javascript:alert(1)'],
            'relative without slash' => ['evil.example'],
            'userinfo' => ['http://localhost@evil.example/'],
        ];
    }

    /**
     * @dataProvider externalTargets
     */
    public function test_login_ignores_external_redirect_to(string $target): void
    {
        $user = $this->customer();

        $this->login(['email_phone' => $user->email, 'password' => self::PASSWORD, 'redirect_to' => $target])
            ->assertRedirect(route('index'));
    }

    public function test_login_ignores_external_session_redirect(): void
    {
        $user = $this->customer();

        $this->withSession(['redirect_after_login' => 'https://evil.example'])
            ->login(['email_phone' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect(route('index'));
    }

    public function test_login_keeps_internal_redirect_to(): void
    {
        $user = $this->customer();

        $this->login(['email_phone' => $user->email, 'password' => self::PASSWORD, 'redirect_to' => url('/cart?x=1')])
            ->assertRedirect(url('/cart?x=1'));

        $this->flushSession();
        auth()->guard('web')->logout();

        $this->login(['email_phone' => $user->email, 'password' => self::PASSWORD, 'redirect_to' => '/checkout'])
            ->assertRedirect(url('/checkout'));
    }

    public function test_register_ignores_external_redirect_to(): void
    {
        $this->post('/register', [
            'first_name' => 'A',
            'last_name' => 'B',
            'email' => 'new@example.com',
            'phone' => '0900000000',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'redirect_to' => 'https://evil.example',
        ])->assertRedirect(route('index'));
    }
}
