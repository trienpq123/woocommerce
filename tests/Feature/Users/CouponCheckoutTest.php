<?php

namespace Tests\Feature\Users;

use App\Models\Coupon;
use App\Models\Orders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CheckoutFixtures;
use Tests\TestCase;

/**
 * COV-08 + COV-09: coupon ở bước checkout (loại giảm giá, min/max, usage_limit, per_user_limit).
 * Giỏ: 1 sản phẩm 200.000 x 1, phí ship mặc định 30.000.
 *
 * @see T03 ARCH-01 (so sánh enum), ARCH-04/SEC-12 (khóa + tăng có điều kiện used_count)
 */
class CouponCheckoutTest extends TestCase
{
    use CheckoutFixtures, RefreshDatabase;

    private User $user;

    private array $cart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'customer']);
        $this->cart = $this->cartLine($this->makeProduct(200000, 50), 1);
    }

    private function latestOrder(): Orders
    {
        return Orders::query()->latest('id')->firstOrFail();
    }

    public function test_percent_coupon_reduces_total(): void
    {
        $coupon = Coupon::factory()->active()->percent(10)->create();

        $this->checkoutAs($this->user, $this->cart, $coupon);

        $order = $this->latestOrder();
        $this->assertEquals(20000, $order->discount_amount);
        $this->assertEquals(30000, $order->shipping_fee);
        $this->assertEquals(210000, $order->total);
        $this->assertSame(1, (int) $coupon->fresh()->used_count);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id, 'order_id' => $order->id, 'user_id' => $this->user->id,
        ]);
    }

    public function test_fixed_coupon_reduces_total(): void
    {
        $coupon = Coupon::factory()->active()->fixed(50000)->create();

        $this->checkoutAs($this->user, $this->cart, $coupon);

        $order = $this->latestOrder();
        $this->assertEquals(50000, $order->discount_amount);
        $this->assertEquals(180000, $order->total);
    }

    public function test_free_ship_coupon_zeroes_shipping_without_double_discount(): void
    {
        $coupon = Coupon::factory()->active()->freeShip()->create();

        $this->checkoutAs($this->user, $this->cart, $coupon);

        $order = $this->latestOrder();
        $this->assertEquals(0, $order->shipping_fee);
        // Khách chỉ trả tiền hàng: không được vừa miễn ship vừa trừ thêm 30.000 vào tổng
        $this->assertEquals(200000, $order->total);
    }

    public function test_max_discount_caps_percent_coupon(): void
    {
        $coupon = Coupon::factory()->active()->percent(50, maxDiscount: 30000)->create();

        $this->checkoutAs($this->user, $this->cart, $coupon);

        $order = $this->latestOrder();
        $this->assertEquals(30000, $order->discount_amount);
        $this->assertEquals(200000, $order->total);
    }

    public function test_min_order_amount_blocks_checkout(): void
    {
        $coupon = Coupon::factory()->active()->create(['min_order_amount' => 500000]);

        $this->checkoutAs($this->user, $this->cart, $coupon)->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, (int) $coupon->fresh()->used_count);
    }

    public function test_apply_endpoint_rejects_coupon_below_min_order(): void
    {
        $coupon = Coupon::factory()->active()->create(['min_order_amount' => 500000]);

        $this->actingAs($this->user)->withSession(['cart' => $this->cart])
            ->postJson('/ajax/coupon/apply', ['code' => $coupon->code, 'subtotal' => 200000])
            ->assertStatus(422);
    }

    /**
     * Server phải tính subtotal từ giỏ, không tin giá trị client gửi.
     *
     * @see T03 SEC-20
     */
    public function test_apply_endpoint_ignores_client_supplied_subtotal(): void
    {
        $coupon = Coupon::factory()->active()->create(['min_order_amount' => 500000]);

        $this->actingAs($this->user)->withSession(['cart' => $this->cart])
            ->postJson('/ajax/coupon/apply', ['code' => $coupon->code, 'subtotal' => 99999999])
            ->assertStatus(422);
    }

    public function test_usage_limit_allows_only_one_checkout(): void
    {
        $coupon = Coupon::factory()->active()->percent(10)->create(['usage_limit' => 1]);
        $other = User::factory()->create(['role' => 'customer']);

        $this->checkoutAs($this->user, $this->cart, $coupon);
        $this->assertDatabaseCount('orders', 1);

        $this->checkoutAs($other, $this->cart, $coupon)->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, (int) $coupon->fresh()->used_count);
    }

    public function test_exhausted_coupon_is_rejected(): void
    {
        $coupon = Coupon::factory()->active()->exhausted(3)->create();

        $this->checkoutAs($this->user, $this->cart, $coupon)->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(3, (int) $coupon->fresh()->used_count);
    }

    public function test_per_user_limit_blocks_second_use_but_not_other_user(): void
    {
        $coupon = Coupon::factory()->active()->percent(10)->create(['per_user_limit' => 1]);
        $other = User::factory()->create(['role' => 'customer']);

        $this->checkoutAs($this->user, $this->cart, $coupon);
        $this->assertDatabaseCount('orders', 1);

        $this->checkoutAs($this->user, $this->cart, $coupon)->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 1);

        $this->checkoutAs($other, $this->cart, $coupon);
        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(2, (int) $coupon->fresh()->used_count);
    }

    public function test_expired_coupon_is_rejected_at_checkout(): void
    {
        $coupon = Coupon::factory()->expired()->create();

        $this->checkoutAs($this->user, $this->cart, $coupon)->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }
}
