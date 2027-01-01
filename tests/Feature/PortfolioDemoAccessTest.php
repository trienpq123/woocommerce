<?php

namespace Tests\Feature;

use Database\Seeders\PortfolioDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioDemoAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_catalogue_is_read_only_and_seed_is_idempotent(): void
    {
        config(['app.portfolio_demo' => true, 'ai.enabled' => false]);
        Storage::fake('public');
        $this->seed(PortfolioDemoSeeder::class);
        $this->seed(PortfolioDemoSeeder::class);

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseCount('product_specs', 9);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('orders', 0);
        foreach (['usb-c-hub', 'wireless-headset', 'mechanical-keyboard'] as $asset) {
            Storage::disk('public')->assertExists("demo/{$asset}.svg");
            $this->get('/product/demo-'.$asset)->assertOk()
                ->assertSee("demo/{$asset}.svg")
                ->assertSee('Không mở bán hoặc giao hàng')
                ->assertDontSee('Chính hãng 100%')
                ->assertDontSee('"offers":', false);
        }

        $this->get('/')->assertOk()->assertSee('Demo USB-C Hub')->assertSee('Kiến trúc hệ thống')
            ->assertDontSee('Hot pick')->assertDontSee('Mua nhanh')
            ->assertDontSee('HoangHaMobile')->assertDontSee('support@hoanghamobile.com');
        $this->get('/product/demo-usb-c-hub')->assertOk()->assertSee('Demo USB-C Hub')
            ->assertSee('HDMI 4K')->assertSee('"@context": "https://schema.org"', false);
        $this->get('/search?query=USB-C')->assertOk()->assertSee('Demo USB-C Hub');
        $this->get('/category/demo-accessories')->assertOk()->assertSee('Demo USB-C Hub');
        $this->get('/blog')->assertOk()->assertSee('How transactional checkout prevents overselling');
        $this->get('/blog/demo-engineering')->assertOk()->assertSee('How transactional checkout prevents overselling');
        $this->get('/blog/demo-engineering/demo-checkout-integrity')->assertOk()->assertSee('How transactional checkout prevents overselling')->assertDontSee('comment_email');
        $this->get('/up')->assertOk();
        $this->get('/checkout')->assertForbidden();
        $this->post('/checkout', [])->assertForbidden();
        $this->post('/cart/add', [])->assertForbidden();
        $this->get('/admin/login')->assertForbidden();
        $this->post('/payment/momo/ipn', [])->assertForbidden();
        $this->get('/payment/vnpay/ipn')->assertForbidden();
        $this->post('/ai/chat', [])->assertForbidden();
        $this->post('/register', [])->assertForbidden();
        $this->post('/api/login', [])->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
    }
}
