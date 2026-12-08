<?php

namespace Tests\Unit\Services\Admin;

use App\Models\Coupon;
use App\Models\Orders;
use App\Repositories\Contracts\CouponRepositoryInterface;
use App\Services\Admin\CouponService;
use Tests\TestCase;

class CouponServiceTest extends TestCase
{
    private CouponService $service;
    private CouponRepositoryInterface $couponRepo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->couponRepo = $this->createMock(CouponRepositoryInterface::class);

        $this->service = new CouponService($this->couponRepo);
    }

    public function test_coupon_not_exists()
    {
        // Arrange
        $couponCode = 'NONEXISTENTCOUPON';

        $this->couponRepo->expects($this->once())
            ->method('existsByCode')
            ->with($couponCode)
            ->willReturn(false);

        // Act
        $result = $this->service->existsByCode($couponCode);

        // Assert
        $this->assertFalse($result);
    }

    //  countpon end expire
    public function test_coupon_end_expire()
    {
        // Arrange
        $coupon = Coupon::factory()->create([
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->subDay(),
        ]);

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_not_active()
    {
        // Arrange
        $coupon = Coupon::factory()->create([
            'is_active' => false,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
        ]);

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_not_started()
    {
        // Arrange
        $coupon = Coupon::factory()->create([
            'is_active' => true,
            'starts_at' => now()->addDay(),
            'expires_at' => now()->addDay(),
        ]);

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_usage_limit_reached()
    {
        // Arrange
        $coupon = Coupon::factory()->create([
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'usage_limit' => 1,
            'used_count' => 1,
        ]);

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_per_user_limit_reached()
    {
        // Arrange
        $coupon = Coupon::factory()->create([
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'per_user_limit' => 1,
            'used_count' => 1,
        ]);

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_subtotal_min_not_met()
    {
        // Arrange
        $coupon = Coupon::factory()->create([
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'min_order_amount' => 100,
            'used_count' => 0,
        ]);
        $order = Orders::factory()->create([
            'sub_total' => 50,
        ]);

        // Act
        $service = app(CouponService::class);
        $result = $service->subtotalMinNotMet($coupon, $order->sub_total);

        // Assert
        $this->assertFalse($result);
    }

}
