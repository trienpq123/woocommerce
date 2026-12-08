<?php

namespace Tests\Feature\Money;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\User;
use App\Services\Admin\CouponService as AdminCouponService;

class CouponDiscountTest extends MoneyTestCase
{
    public function test_percent_coupon_discounts_subtotal(): void
    {
        $coupon = $this->makeCoupon(['type' => CouponType::PERCENT->value, 'value' => 10]);

        $this->assertSame(20000.0, $coupon->calculateDiscount(200000));
    }

    public function test_fixed_coupon_discounts_fixed_amount(): void
    {
        $coupon = $this->makeCoupon(['type' => CouponType::FIXED->value, 'value' => 50000]);

        $this->assertSame(50000.0, $coupon->calculateDiscount(200000));
    }

    public function test_fixed_coupon_never_exceeds_subtotal(): void
    {
        $coupon = $this->makeCoupon(['type' => CouponType::FIXED->value, 'value' => 500000]);

        $this->assertSame(200000.0, $coupon->calculateDiscount(200000));
    }

    public function test_percent_coupon_is_capped_by_max_discount(): void
    {
        $coupon = $this->makeCoupon([
            'type' => CouponType::PERCENT->value,
            'value' => 50,
            'max_discount' => 30000,
        ]);

        $this->assertSame(30000.0, $coupon->calculateDiscount(200000));
    }

    public function test_free_ship_coupon_value_is_the_flat_shipping_fee(): void
    {
        $coupon = $this->makeCoupon(['type' => CouponType::FREE_SHIP->value, 'value' => 0]);

        $this->assertSame((float) Coupon::FLAT_SHIPPING_FEE, $coupon->calculateDiscount(200000));
    }

    public function test_checkout_with_percent_coupon_persists_discount_and_total(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['price' => 100000]);
        $coupon = $this->makeCoupon(['type' => CouponType::PERCENT->value, 'value' => 10]);

        $order = $this->checkout($user, [$this->cartLine($product, 2)], $coupon);

        $this->assertEquals(200000, $order->sub_total);
        $this->assertEquals(20000, $order->discount_amount);
        $this->assertEquals(Coupon::FLAT_SHIPPING_FEE, $order->shipping_fee);
        $this->assertEquals(200000 - 20000 + Coupon::FLAT_SHIPPING_FEE, $order->total);
        $this->assertSame($coupon->code, $order->coupon_code);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_checkout_with_fixed_coupon_and_max_discount(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['price' => 100000]);
        $coupon = $this->makeCoupon([
            'type' => CouponType::FIXED->value,
            'value' => 80000,
            'max_discount' => 50000,
        ]);

        $order = $this->checkout($user, [$this->cartLine($product, 1)], $coupon);

        $this->assertEquals(50000, $order->discount_amount);
        $this->assertEquals(100000 - 50000 + Coupon::FLAT_SHIPPING_FEE, $order->total);
    }

    public function test_checkout_with_free_ship_coupon_sets_shipping_fee_to_zero(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['price' => 100000]);
        $coupon = $this->makeCoupon(['type' => CouponType::FREE_SHIP->value, 'value' => 0]);

        $order = $this->checkout($user, [$this->cartLine($product, 1)], $coupon);

        $this->assertEquals(0, $order->shipping_fee);
        $this->assertEquals(0, $order->discount_amount);
        $this->assertEquals(100000, $order->total);
    }

    public function test_checkout_without_coupon_charges_flat_shipping(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['price' => 100000]);

        $order = $this->checkout($user, [$this->cartLine($product, 1)]);

        $this->assertEquals(Coupon::FLAT_SHIPPING_FEE, $order->shipping_fee);
        $this->assertEquals(100000 + Coupon::FLAT_SHIPPING_FEE, $order->total);
        $this->assertNull($order->coupon_code);
    }

    public function test_admin_subtotal_min_not_met_reads_min_order_amount(): void
    {
        $coupon = $this->makeCoupon(['min_order_amount' => 100000]);
        $service = app(AdminCouponService::class);

        $this->assertTrue($service->subtotalMinNotMet($coupon, 50000));
        $this->assertFalse($service->subtotalMinNotMet($coupon, 150000));
    }
}
