<?php

namespace Tests\Feature\Users;

use App\Models\Orders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CheckoutFixtures;
use Tests\TestCase;

/**
 * COV-11: giá trong giỏ (session/Redis) bị sửa thì đơn vẫn phải dùng giá trong DB.
 *
 * @see T03 ARCH-07, SEC-20
 */
class CheckoutPriceIntegrityTest extends TestCase
{
    use CheckoutFixtures, RefreshDatabase;

    public function test_order_uses_db_price_when_cart_price_is_tampered(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $product = $this->makeProduct(500000, 10);
        $cart = $this->cartLine($product, 2, price: 1000); // giá giả

        $this->checkoutAs($user, $cart);

        $order = Orders::firstOrFail();
        $this->assertEquals(1000000, $order->sub_total, 'sub_total phải = giá DB x số lượng');
        $this->assertEquals(1030000, $order->total);
        $this->assertDatabaseHas('order_details', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'price' => 500000,
            'quantity' => 2,
        ]);
    }

    public function test_order_uses_sale_price_from_db(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $product = $this->makeProduct(500000, 10);
        $product->update(['sale_price' => 400000]);
        $cart = $this->cartLine($product, 1, price: 1);

        $this->checkoutAs($user, $cart);

        $this->assertEquals(400000, Orders::firstOrFail()->sub_total);
    }

    public function test_quantity_must_be_positive(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $product = $this->makeProduct(100000, 10);
        $cart = $this->cartLine($product, -3);

        $this->checkoutAs($user, $cart);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, (int) $product->fresh()->stock_quantity);
    }
}
