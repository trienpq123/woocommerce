<?php

namespace Tests\Unit\Services\Admin;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Orders;
use App\Models\User;
use App\Repositories\Contracts\CouponRepositoryInterface;
use App\Services\Admin\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponServiceTest extends TestCase
{
    use RefreshDatabase;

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
        $coupon = Coupon::factory()->expired()->create();

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_not_active()
    {
        // Arrange
        $coupon = Coupon::factory()->inactive()->create();

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_not_started()
    {
        // Arrange
        $coupon = Coupon::factory()->notStarted()->create();

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_usage_limit_reached()
    {
        // Arrange
        $coupon = Coupon::factory()->active()->exhausted(1)->create();

        // Act
        $result = $coupon->isValid();

        // Assert
        $this->assertFalse($result);
    }

    public function test_coupon_per_user_limit_reached()
    {
        // Arrange: mỗi user được dùng 1 lần, user này đã dùng 1 lần
        $user = User::factory()->create();
        $coupon = Coupon::factory()->active()->create([
            'per_user_limit' => 1,
        ]);
        $order = Orders::factory()->create(['user_id' => $user->id]);
        CouponUsage::create([
            'coupon_id' => $coupon->id,
            'order_id' => $order->id,
            'user_id' => $user->id,
        ]);

        // Act + Assert
        $this->assertFalse($coupon->isValidForUser($user->id));

        $otherUser = User::factory()->create();
        $this->assertTrue($coupon->isValidForUser($otherUser->id));
    }

    public function test_coupon_subtotal_min_not_met()
    {
        // Arrange
        $coupon = Coupon::factory()->active()->create([
            'min_order_amount' => 100,
        ]);
        $order = Orders::factory()->create([
            'sub_total' => 50,
        ]);

        // Act
        $service = app(CouponService::class);
        $result = $service->subtotalMinNotMet($coupon, $order->sub_total);

        // Assert: subtotal 50 < min_order_amount 100 → "chưa đạt mức tối thiểu" phải là true.
        // @see T03: CouponService.php:70 đang đọc cột không tồn tại `subtotal_min` nên trả về null/false.
        $this->assertTrue($result);
    }

}
