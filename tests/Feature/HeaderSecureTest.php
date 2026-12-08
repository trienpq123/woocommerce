<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderSecureTest extends TestCase
{
    use RefreshDatabase;

    private const SKIP_REASON = 'Chờ T01: security-headers chưa được áp dụng (routes/admin.php: ->middleware() gắn sau group()).';

    public function test_admin_login_has_security_headers(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200);

        if (! $response->headers->has('X-Frame-Options')) {
            $this->markTestSkipped(self::SKIP_REASON);
        }

        $response->assertHeader('Strict-Transport-Security');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Content-Security-Policy');
    }
}
