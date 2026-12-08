<?php

namespace Tests\Unit\Services;

use App\Enums\PaymentMethod;
use App\Services\Users\CheckoutService;
use App\Services\Users\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    private CheckoutService $checkoutService;

    private $mockOrderRepository;

    private CouponService $couponService;

    private \App\Services\Users\ProductService $productService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->couponService = new CouponService;
        $this->productService = new \App\Services\Users\ProductService;
        $this->mockOrderRepository = $this->createMock(\App\Repositories\Users\Contracts\OrdersRepositoryInterface::class);
        $this->checkoutService = new CheckoutService($this->mockOrderRepository, $this->couponService, $this->productService);
    }

    public function test_create_order_voi_coupon_khong_hop_le(): void
    {
        $orderData = [
            'full_name' => 'Test User',
            'email_address' => 'test@example.com',
            'phone_number' => '0123456789',
            'address' => '123 Test St',
            'total_amount' => 200000,
            'payment_method' => PaymentMethod::COD->value,
            'carts' => [
                ['product_id' => 1, 'price' => 200000, 'quantity' => 1],
            ],
        ];

        Session::put('applied_coupon', [
            'code' => 'INVALID',
            'id' => 999,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Mã giảm giá "INVALID" không còn hợp lệ');

        $this->checkoutService->createOrder($orderData);
    }

    public function test_create_order_voi_coupon_het_han(): void
    {
        $couponData = [
            'code' => 'EXPIRED',
            'id' => 999,
        ];

        $orderData = [
            'full_name' => 'Test User',
            'email_address' => 'test@example.com',
            'phone_number' => '0123456789',
            'address' => '123 Test St',
            'total_amount' => 200000,
            'payment_method' => PaymentMethod::COD->value,
            'carts' => [
                ['product_id' => 1, 'price' => 200000, 'quantity' => 1],
            ],
        ];

        Session::put('applied_coupon', $couponData);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Mã giảm giá "EXPIRED" không còn hợp lệ');

        $this->checkoutService->createOrder($orderData);
    }
}
