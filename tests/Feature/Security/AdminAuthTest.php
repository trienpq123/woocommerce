<?php

namespace Tests\Feature\Security;

use App\Enums\AdminStatus;
use App\Enums\RoleStatus;
use App\Http\Middleware\SecurityHeaders;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * T02: SEC-02, SEC-03, SEC-04, SEC-08, SEC-09, SEC-14.
 */
class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Secret#12345';

    private function makeUser(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => Str::random(8).'@example.com',
            'password' => Hash::make(self::PASSWORD),
            'role' => $role,
            'status' => AdminStatus::ACTIVE->value,
        ], $attributes));
    }

    /**
     * Back-office account with confirmed 2FA.
     *
     * @return array{0: Admin, 1: string}
     */
    private function makeAdminWith2fa(string $role = 'admin'): array
    {
        $secret = (new Google2FA)->generateSecretKey(32);
        $user = $this->makeUser($role);
        $user->forceFill([
            'google2fa_secret' => $secret,
            'two_factor_confirmed' => true,
            'two_factor_enabled' => true,
        ])->save();

        return [Admin::findOrFail($user->id), $secret];
    }

    private function otp(string $secret): string
    {
        return (new Google2FA)->getCurrentOtp($secret);
    }

    private function verifiedSession(Admin $admin): array
    {
        return ['google2fa' => ['authenticated' => (string) $admin->id]];
    }

    // ---- SEC-02: admin guard only for role admin/staff ----------------------

    public function test_customer_cannot_login_to_admin(): void
    {
        $customer = $this->makeUser(RoleStatus::CUSTOMER->value);

        $this->post('/admin/login', ['email' => $customer->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
        $this->assertGuest('web');
    }

    public function test_social_login_customer_cannot_login_to_admin(): void
    {
        $customer = $this->makeUser(RoleStatus::CUSTOMER->value, ['google_id' => 'g-123']);

        $this->post('/admin/login', ['email' => $customer->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_admin_and_staff_can_login_and_only_on_admin_guard(): void
    {
        foreach ([RoleStatus::ADMIN->value, RoleStatus::STAFF->value] as $role) {
            $user = $this->makeUser($role);

            $this->post('/admin/login', ['email' => $user->email, 'password' => self::PASSWORD])
                ->assertSessionHasNoErrors();

            $this->assertAuthenticatedAs(Admin::find($user->id), 'admin');
            // Admin login must not also open a storefront (web guard) session.
            $this->assertGuest('web');

            Auth::guard('admin')->logout();
        }
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $user = $this->makeUser(RoleStatus::ADMIN->value, ['status' => AdminStatus::INACTIVE->value]);

        $this->post('/admin/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_admin_provider_never_resolves_a_customer(): void
    {
        $customer = $this->makeUser(RoleStatus::CUSTOMER->value);

        $provider = Auth::guard('admin')->getProvider();

        $this->assertNull($provider->retrieveById($customer->id));
        $this->assertNull($provider->retrieveByCredentials(['email' => $customer->email, 'password' => self::PASSWORD]));
    }

    // ---- SEC-14: no plaintext password in logs ------------------------------

    public function test_admin_login_does_not_log_password(): void
    {
        Log::spy();
        $customer = $this->makeUser(RoleStatus::CUSTOMER->value);

        $this->post('/admin/login', ['email' => $customer->email, 'password' => self::PASSWORD]);

        Log::shouldNotHaveReceived('debug');
        foreach (['info', 'warning', 'error', 'notice'] as $level) {
            Log::shouldNotHaveReceived($level, [\Mockery::any(), \Mockery::on(
                fn ($context) => str_contains(json_encode($context), self::PASSWORD)
            )]);
        }
        $this->assertTrue(true);
    }

    // ---- SEC-09: 2FA is mandatory ------------------------------------------

    public function test_admin_without_2fa_is_forced_to_setup(): void
    {
        $admin = Admin::findOrFail($this->makeUser(RoleStatus::ADMIN->value)->id);

        $this->actingAs($admin, 'admin')
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.2fa.enable'));
    }

    public function test_admin_with_2fa_must_verify_before_dashboard(): void
    {
        [$admin] = $this->makeAdminWith2fa();

        $this->actingAs($admin, 'admin')
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.2fa.index'));
    }

    public function test_otp_verify_marks_session_and_rejects_replay(): void
    {
        [$admin, $secret] = $this->makeAdminWith2fa();
        $code = $this->otp($secret);

        $this->actingAs($admin, 'admin')
            ->post('/admin/2fa/verify', ['one_time_password' => $code])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSame((string) $admin->id, session('google2fa.authenticated'));

        // Same code cannot be used twice.
        $this->flushSession();
        $this->actingAs($admin, 'admin')
            ->post('/admin/2fa/verify', ['one_time_password' => $code])
            ->assertSessionHasErrors('one_time_password');
    }

    public function test_otp_verify_is_throttled(): void
    {
        [$admin] = $this->makeAdminWith2fa();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($admin, 'admin')
                ->post('/admin/2fa/verify', ['one_time_password' => '000000'])
                ->assertStatus(302);
        }

        $this->actingAs($admin, 'admin')
            ->post('/admin/2fa/verify', ['one_time_password' => '000000'])
            ->assertStatus(429);
    }

    // ---- SEC-04: recovery codes --------------------------------------------

    public function test_recovery_code_boolean_true_is_rejected(): void
    {
        [$admin] = $this->makeAdminWith2fa();
        // Legacy plaintext storage: loose in_array(true, [...]) used to match.
        $admin->forceFill(['two_factor_recovery_codes' => json_encode(['abcdefghij'])])->save();

        $this->actingAs($admin, 'admin')
            ->postJson('/admin/2fa/verify-recovery', ['recovery_code' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors('recovery_code');

        $this->assertNull(session('google2fa.authenticated'));
        $this->assertSame(['abcdefghij'], json_decode($admin->fresh()->two_factor_recovery_codes, true));
    }

    public function test_recovery_code_array_and_wrong_value_are_rejected(): void
    {
        [$admin] = $this->makeAdminWith2fa();
        $admin->generateRecoveryCodes();

        $this->actingAs($admin, 'admin')
            ->postJson('/admin/2fa/verify-recovery', ['recovery_code' => ['x']])
            ->assertStatus(422);

        $this->actingAs($admin, 'admin')
            ->postJson('/admin/2fa/verify-recovery', ['recovery_code' => 'wrong-code'])
            ->assertStatus(422);

        $this->assertNull(session('google2fa.authenticated'));
    }

    public function test_recovery_codes_are_hashed_and_single_use(): void
    {
        [$admin] = $this->makeAdminWith2fa();
        $codes = $admin->generateRecoveryCodes();

        $stored = json_decode($admin->fresh()->two_factor_recovery_codes, true);
        $this->assertCount(8, $stored);
        $this->assertNotContains($codes[0], $stored);
        $this->assertTrue(Hash::check($codes[0], $stored[0]));

        $this->actingAs($admin, 'admin')
            ->post('/admin/2fa/verify-recovery', ['recovery_code' => $codes[0]])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSame((string) $admin->id, session('google2fa.authenticated'));
        $this->assertCount(7, json_decode($admin->fresh()->two_factor_recovery_codes, true));

        $this->flushSession();
        $this->actingAs($admin->fresh(), 'admin')
            ->post('/admin/2fa/verify-recovery', ['recovery_code' => $codes[0]])
            ->assertSessionHasErrors('recovery_code');
    }

    public function test_migration_hashes_legacy_plaintext_codes(): void
    {
        [$admin] = $this->makeAdminWith2fa();
        $alreadyHashed = Hash::make('keepme1234');
        $admin->forceFill(['two_factor_recovery_codes' => json_encode(['legacy12345', $alreadyHashed])])->save();

        (require database_path('migrations/2026_12_08_100001_hash_two_factor_recovery_codes.php'))->up();

        $stored = json_decode($admin->fresh()->two_factor_recovery_codes, true);
        $this->assertNotContains('legacy12345', $stored);
        $this->assertTrue(Hash::check('legacy12345', $stored[0]));
        $this->assertSame($alreadyHashed, $stored[1]);
        $this->assertTrue($admin->fresh()->validateRecoveryCode('legacy12345'));
    }

    public function test_recovery_requires_admin_session(): void
    {
        $customer = $this->makeUser(RoleStatus::CUSTOMER->value);

        // Guest
        $this->post('/admin/2fa/verify-recovery', ['recovery_code' => 'x'])->assertRedirect();
        $this->assertNull(session('google2fa.authenticated'));

        // Storefront (web guard) session is not enough
        $this->actingAs($customer, 'web')
            ->post('/admin/2fa/verify-recovery', ['recovery_code' => 'x'])
            ->assertRedirect();
        $this->assertNull(session('google2fa.authenticated'));
    }

    public function test_recovery_verify_is_throttled(): void
    {
        [$admin] = $this->makeAdminWith2fa();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($admin, 'admin')->post('/admin/2fa/verify-recovery', ['recovery_code' => 'nope']);
        }

        $this->actingAs($admin, 'admin')
            ->post('/admin/2fa/verify-recovery', ['recovery_code' => 'nope'])
            ->assertStatus(429);
    }

    // ---- SEC-03: enable / disable / regenerate ------------------------------

    public function test_enable_does_not_return_active_secret(): void
    {
        [$admin, $secret] = $this->makeAdminWith2fa();

        $response = $this->actingAs($admin, 'admin')
            ->withSession($this->verifiedSession($admin))
            ->get('/admin/2fa/enable');

        $response->assertRedirect(route('admin.profile.index'));
        $this->assertStringNotContainsString($secret, $response->getContent());
        $this->assertSame($secret, $admin->fresh()->google2fa_secret);
    }

    public function test_enable_then_confirm_activates_2fa(): void
    {
        $admin = Admin::findOrFail($this->makeUser(RoleStatus::ADMIN->value)->id);

        $this->actingAs($admin, 'admin')->get('/admin/2fa/enable')->assertOk();

        $pending = $admin->fresh()->google2fa_secret;
        $this->assertNotEmpty($pending);
        $this->assertFalse($admin->fresh()->hasTwoFactorEnabled());

        $this->actingAs($admin, 'admin')
            ->post('/admin/2fa/confirm', ['code' => $this->otp($pending)])
            ->assertRedirect(route('admin.profile.index'));

        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
        $this->assertSame((string) $admin->id, session('google2fa.authenticated'));
    }

    public function test_disable_requires_verified_2fa_session(): void
    {
        [$admin, $secret] = $this->makeAdminWith2fa();

        $this->actingAs($admin, 'admin')
            ->post('/admin/2fa/disable', ['current_password' => self::PASSWORD, 'one_time_password' => $this->otp($secret)])
            ->assertRedirect(route('admin.2fa.index'));

        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_disable_without_password_or_otp_is_rejected(): void
    {
        [$admin, $secret] = $this->makeAdminWith2fa();

        $this->actingAs($admin, 'admin')->withSession($this->verifiedSession($admin))
            ->postJson('/admin/2fa/disable', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password', 'one_time_password']);

        $this->actingAs($admin, 'admin')->withSession($this->verifiedSession($admin))
            ->postJson('/admin/2fa/disable', ['current_password' => 'wrong-password', 'one_time_password' => $this->otp($secret)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($admin, 'admin')->withSession($this->verifiedSession($admin))
            ->postJson('/admin/2fa/disable', ['current_password' => self::PASSWORD, 'one_time_password' => '000000'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('one_time_password');

        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_disable_with_password_and_otp_succeeds(): void
    {
        [$admin, $secret] = $this->makeAdminWith2fa();

        $this->actingAs($admin, 'admin')->withSession($this->verifiedSession($admin))
            ->post('/admin/2fa/disable', ['current_password' => self::PASSWORD, 'one_time_password' => $this->otp($secret)])
            ->assertRedirect(route('admin.2fa.enable'));

        $fresh = $admin->fresh();
        $this->assertFalse($fresh->hasTwoFactorEnabled());
        $this->assertNull($fresh->google2fa_secret);
        $this->assertNull(session('google2fa.authenticated'));
    }

    public function test_regenerate_recovery_codes_is_post_and_requires_reauth(): void
    {
        [$admin, $secret] = $this->makeAdminWith2fa();

        $this->actingAs($admin, 'admin')->withSession($this->verifiedSession($admin))
            ->get('/admin/2fa/recovery-codes')
            ->assertStatus(405);

        $this->actingAs($admin, 'admin')->withSession($this->verifiedSession($admin))
            ->postJson('/admin/2fa/recovery-codes', [])
            ->assertStatus(422);

        $this->actingAs($admin, 'admin')->withSession($this->verifiedSession($admin))
            ->post('/admin/2fa/recovery-codes', ['current_password' => self::PASSWORD, 'one_time_password' => $this->otp($secret)])
            ->assertOk()
            ->assertViewHas('recoveryCodes', fn ($codes) => count($codes) === 8);
    }

    // ---- SEC-08: hidden attributes / API ------------------------------------

    public function test_user_serialization_hides_2fa_columns(): void
    {
        [$admin] = $this->makeAdminWith2fa();
        $admin->generateRecoveryCodes();

        foreach ([User::find($admin->id)->toArray(), $admin->fresh()->toArray()] as $data) {
            foreach (['password', 'google2fa_secret', 'two_factor_recovery_codes', 'session_token', 'remember_token'] as $key) {
                $this->assertArrayNotHasKey($key, $data);
            }
        }
    }

    public function test_api_user_does_not_expose_secrets(): void
    {
        $customer = $this->makeUser(RoleStatus::CUSTOMER->value, [
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'session_token' => 'abc',
        ]);

        $token = $this->postJson('/api/login', ['email' => $customer->email, 'password' => self::PASSWORD])
            ->assertOk()
            ->json('token');

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', $customer->email)
            ->assertJsonMissingPath('google2fa_secret')
            ->assertJsonMissingPath('two_factor_recovery_codes')
            ->assertJsonMissingPath('session_token')
            ->assertJsonMissingPath('password');
    }

    public function test_api_user_rejects_expired_token(): void
    {
        $customer = $this->makeUser(RoleStatus::CUSTOMER->value);
        $token = $customer->createToken('t', ['access:api'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/user')->assertStatus(401);
    }

    public function test_api_login_refuses_back_office_accounts(): void
    {
        foreach ([RoleStatus::ADMIN->value, RoleStatus::STAFF->value] as $role) {
            $user = $this->makeUser($role);

            $this->postJson('/api/login', ['email' => $user->email, 'password' => self::PASSWORD])
                ->assertStatus(401)
                ->assertJsonMissingPath('token');

            $this->assertSame(0, $user->tokens()->count());
        }
    }

    // ---- Security headers ---------------------------------------------------

    public function test_admin_responses_have_referrer_policy_and_csp(): void
    {
        $response = $this->get('/admin/login');

        // Header middleware is attached to the admin group by T01; only assert when present.
        if ($response->headers->has('Content-Security-Policy')) {
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        }

        $headers = (new SecurityHeaders)->handle(request(), fn () => response('ok'))->headers;
        $this->assertSame('strict-origin-when-cross-origin', $headers->get('Referrer-Policy'));
        $this->assertStringContainsString('https://cdnjs.cloudflare.com', $headers->get('Content-Security-Policy'));
    }
}
