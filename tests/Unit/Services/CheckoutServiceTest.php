<?php

namespace Tests\Unit\Services;

use App\Enums\PaymentMethod;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Repositories\Users\Contracts\OrdersRepositoryInterface;
use App\Repositories\Users\OrderRepository;
use App\Services\Users\CheckoutService;
use App\Services\Users\CouponService;
use App\Services\Users\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    private CheckoutService $checkoutService;

    private $mockOrderRepository;

    private CouponService $couponService;

    private ProductService $productService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->couponService = new CouponService;
        $this->productService = new ProductService;
        $this->mockOrderRepository = $this->createMock(OrdersRepositoryInterface::class);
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

    /**
     * COV-07: lỗi giữa chừng khi checkout phải rollback toàn bộ
     * (đơn, chi tiết đơn, tồn kho đã trừ, coupon usage, used_count).
     *
     * @see T03 ARCH-02, ARCH-04
     */
    public function test_create_order_rollback_khi_loi_giua_chung(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $p1 = Product::factory()->create(['price' => 100000, 'sale_price' => 0, 'stock_quantity' => 5]);
        $p2 = Product::factory()->create(['price' => 50000, 'sale_price' => 0, 'stock_quantity' => 5]);
        $coupon = Coupon::factory()->active()->percent(10)->create();

        // Lần trừ kho thứ nhất chạy thật, lần thứ hai ném lỗi
        $productService = \Mockery::mock(ProductService::class)->makePartial();
        $productService->shouldReceive('decrementStock')->once()->ordered()->passthru();
        $productService->shouldReceive('decrementStock')->once()->ordered()
            ->andThrow(new \RuntimeException('Mô phỏng lỗi giữa chừng'));

        $service = new CheckoutService(
            new OrderRepository,
            new CouponService,
            $productService
        );

        Session::put('applied_coupon', ['code' => $coupon->code, 'id' => $coupon->id]);

        try {
            $service->createOrder([
                'full_name' => 'Rollback',
                'email_address' => 'rb@example.com',
                'phone_number' => '0900000000',
                'address' => '1 Test',
                'total_amount' => 150000,
                'payment_method' => PaymentMethod::COD->value,
                'carts' => [
                    ['product_id' => $p1->id, 'price' => 100000, 'quantity' => 2],
                    ['product_id' => $p2->id, 'price' => 50000, 'quantity' => 1],
                ],
            ]);
            $this->fail('Phải ném exception');
        } catch (\RuntimeException $e) {
            $this->assertSame('Mô phỏng lỗi giữa chừng', $e->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_details', 0);
        $this->assertDatabaseCount('coupon_usages', 0);
        $this->assertSame(0, (int) $coupon->fresh()->used_count);
        $this->assertSame(5, (int) $p1->fresh()->stock_quantity);
        $this->assertSame(5, (int) $p2->fresh()->stock_quantity);
    }

    /**
     * COV-07: một dòng hết hàng thì cả đơn không được tạo, dòng còn lại không bị trừ kho.
     *
     * @see T03 ARCH-02
     */
    public function test_create_order_tu_choi_toan_bo_khi_mot_dong_vuot_ton_kho(): void
    {
        $this->actingAs(User::factory()->create());

        $ok = Product::factory()->create(['price' => 100000, 'sale_price' => 0, 'stock_quantity' => 5]);
        $low = Product::factory()->create(['price' => 50000, 'sale_price' => 0, 'stock_quantity' => 1]);

        $service = app(CheckoutService::class);

        $this->expectException(\InvalidArgumentException::class);

        try {
            $service->createOrder([
                'full_name' => 'X', 'email_address' => 'x@example.com', 'phone_number' => '0900000000',
                'address' => '1 Test', 'total_amount' => 200000, 'payment_method' => PaymentMethod::COD->value,
                'carts' => [
                    ['product_id' => $ok->id, 'price' => 100000, 'quantity' => 1],
                    ['product_id' => $low->id, 'price' => 50000, 'quantity' => 3],
                ],
            ]);
        } finally {
            $this->assertDatabaseCount('orders', 0);
            $this->assertSame(5, (int) $ok->fresh()->stock_quantity);
            $this->assertSame(1, (int) $low->fresh()->stock_quantity);
        }
    }
}
