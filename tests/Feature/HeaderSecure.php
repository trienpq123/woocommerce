<?php

namespace Tests\Feature;

use Tests\TestCase;

class HeaderSecure extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_secure_headers_are_present(): void
    {
        $response = $this->get('/');
        $response->assertHeader('Strict-Transport-Security');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Content-Security-Policy');

        $response->assertStatus(200);
    }
}
