<?php

namespace Tests\Feature;

use Tests\TestCase;

class HeaderSecureTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get(route('admin.login'));

        try {
            $response->assertHeader('Strict-Transport-Security');
            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        } catch (\Throwable $v) {
            $this->assertTrue(false, $v->getMessage());
        }

        $response->assertStatus(200);
    }
}
