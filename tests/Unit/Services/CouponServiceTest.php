<?php

namespace Tests\Unit\Services;

use App\Models\Coupon;
use App\Models\User;
use App\Services\Users\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponServiceTest extends TestCase
{
    use RefreshDatabase;

    private CouponService $couponService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->couponService = new CouponService;
    }

    public function test_validate_tra_ve_false_khi_coupon_khong_ton_tai(): void
    {
        $result = $this->couponService->validate('INVALID123', 100000);

        $this->assertFalse($result['valid']);
        $this->assertEquals('Mã giảm giá không tồn tại.', $result['message']);
    }

    public function test_validate_tra_ve_false_khi_coupon_het_han(): void
    {
        $coupon = Coupon::create([
            'code' => 'EXPIRED',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);

        $result = $this->couponService->validate('EXPIRED', 100000);

        $this->assertFalse($result['valid']);
        $this->assertEquals('Mã giảm giá đã hết hạn hoặc không còn hiệu lực.', $result['message']);
    }

    public function test_validate_tra_ve_false_khi_coupon_chua_kich_hoat(): void
    {
        $coupon = Coupon::create([
            'code' => 'FUTURE',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'starts_at' => now()->addDay(),
        ]);

        $result = $this->couponService->validate('FUTURE', 100000);

        $this->assertFalse($result['valid']);
        $this->assertEquals('Mã giảm giá đã hết hạn hoặc không còn hiệu lực.', $result['message']);
    }

    public function test_validate_tra_ve_false_khi_coupon_khong_hoat_dong(): void
    {
        $coupon = Coupon::create([
            'code' => 'INACTIVE',
            'type' => 'percent',
            'value' => 10,
            'is_active' => false,
        ]);

        $result = $this->couponService->validate('INACTIVE', 100000);

        $this->assertFalse($result['valid']);
        $this->assertEquals('Mã giảm giá đã hết hạn hoặc không còn hiệu lực.', $result['message']);
    }

    public function test_validate_tra_ve_false_khi_vuot_qua_so_lan_su_dung(): void
    {
        $coupon = Coupon::create([
            'code' => 'LIMITED',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'usage_limit' => 5,
            'used_count' => 5,
        ]);

        $result = $this->couponService->validate('LIMITED', 100000);

        $this->assertFalse($result['valid']);
        $this->assertEquals('Mã giảm giá đã hết hạn hoặc không còn hiệu lực.', $result['message']);
    }

    public function test_validate_tra_ve_false_khi_khong_du_min_order(): void
    {
        $coupon = Coupon::create([
            'code' => 'MINORDER',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'min_order_amount' => 500000,
        ]);

        $result = $this->couponService->validate('MINORDER', 100000);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('500.000₫', $result['message']);
    }

    public function test_validate_tra_ve_false_khi_user_khong_duoc_ap_dung(): void
    {
        $coupon = Coupon::create([
            'code' => 'USERONLY',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'user_ids' => [1, 2, 3],
        ]);
        $user = User::factory()->create(['id' => 999]);

        $result = $this->couponService->validate('USERONLY', 100000, $user->id);

        $this->assertFalse($result['valid']);
        $this->assertEquals('Mã giảm giá này không áp dụng cho tài khoản của bạn.', $result['message']);
    }

    public function test_validate_tra_ve_false_khi_cart_items_khong_duoc_ap_dung(): void
    {
        $coupon = Coupon::create([
            'code' => 'PRODUCTONLY',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'product_ids' => [1, 2, 3],
        ]);
        $cartItems = [
            ['product_id' => 100, 'category_id' => 1, 'price' => 50000, 'quantity' => 1],
        ];

        $result = $this->couponService->validate('PRODUCTONLY', 100000, null, $cartItems);

        $this->assertFalse($result['valid']);
        $this->assertEquals('Mã giảm giá này không áp dụng cho sản phẩm trong giỏ hàng.', $result['message']);
    }

    public function test_validate_tinh_discount_percent(): void
    {
        $coupon = Coupon::create([
            'code' => 'SALE10',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
        ]);

        $result = $this->couponService->validate('SALE10', 100000);

        $this->assertTrue($result['valid']);
        $this->assertEquals(10000, $result['discount']);
        $this->assertEquals('percent', $result['type']);
    }

    public function test_validate_tinh_discount_fixed(): void
    {
        $coupon = Coupon::create([
            'code' => 'FIXED50K',
            'type' => 'fixed',
            'value' => 50000,
            'is_active' => true,
        ]);

        $result = $this->couponService->validate('FIXED50K', 100000);

        $this->assertTrue($result['valid']);
        $this->assertEquals(50000, $result['discount']);
    }

    public function test_validate_ap_dung_max_discount(): void
    {
        $coupon = Coupon::create([
            'code' => 'PERCENT50',
            'type' => 'percent',
            'value' => 50,
            'is_active' => true,
            'max_discount' => 30000,
        ]);

        $result = $this->couponService->validate('PERCENT50', 100000);

        $this->assertTrue($result['valid']);
        $this->assertEquals(30000, $result['discount']);
    }

    public function test_validate_coupon_free_ship(): void
    {
        $coupon = Coupon::create([
            'code' => 'FREESHIP',
            'type' => 'free_ship',
            'value' => 0,
            'is_active' => true,
        ]);

        $result = $this->couponService->validate('FREESHIP', 100000);

        $this->assertTrue($result['valid']);
        $this->assertEquals(30000, $result['discount']);
    }

    public function test_validate_case_insensitive(): void
    {
        Coupon::create([
            'code' => 'TESTCODE',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
        ]);

        $result = $this->couponService->validate('testcode', 100000);

        $this->assertTrue($result['valid']);
    }

    public function test_record_usage_tao_usage_va_tang_used_count(): void
    {
        $coupon = Coupon::create([
            'code' => 'RECORDTEST',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'used_count' => 0,
        ]);
        $order = \App\Models\Orders::factory()->create();
        // coupon_usages.user_id has a FK to users (T12), so the user must exist.
        $user = \App\Models\User::factory()->create();

        $this->couponService->recordUsage($coupon->id, $order->id, $user->id);

        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'order_id' => $order->id,
            'user_id' => $user->id,
        ]);

        $coupon->refresh();
        $this->assertEquals(1, $coupon->used_count);
    }

    public function test_record_usage_khong_luu_user_id_khi_null(): void
    {
        $coupon = Coupon::create([
            'code' => 'RECORDTEST2',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
        ]);
        $order = \App\Models\Orders::factory()->create();

        $this->couponService->recordUsage($coupon->id, $order->id, null);

        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'order_id' => $order->id,
            'user_id' => null,
        ]);
    }
}
