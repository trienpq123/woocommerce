<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\Payment\PaymentStateResult;
use App\Services\Payment\PaymentStateService;
use App\Services\Users\OrderCancellationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CheckoutFixtures;
use Tests\TestCase;

class PaymentStateTest extends TestCase
{
    use CheckoutFixtures, RefreshDatabase;

    private User $user;

    private Product $product;

    private Coupon $coupon;

    private Orders $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->product = $this->makeProduct(100000, 3);
        $this->coupon = Coupon::factory()->create(['used_count' => 1]);
        $this->order = $this->makeOrderFor($this->user, [
            'total' => 200000,
            'payment_status' => PaymentStatus::PROCESS->value,
            'status' => OrderStatus::PROCESS->value,
        ]);
        $this->order->orderDetails()->create([
            'product_id' => $this->product->id, 'quantity' => 2, 'price' => 100000, 'sub_total' => 200000,
        ]);
        CouponUsage::create(['coupon_id' => $this->coupon->id, 'order_id' => $this->order->id, 'user_id' => $this->user->id]);
    }

    private function state(): PaymentStateService
    {
        return app(PaymentStateService::class);
    }

    public function test_late_failure_does_not_undo_a_paid_order(): void
    {
        $this->assertSame(PaymentStateResult::PAID, $this->state()->markPaid($this->order, 'momo', 'T1', 200000, []));
        $this->state()->markFailed($this->order, 'momo', 'T2', 200000, []);

        $this->assertSame(PaymentStatus::CONFIRM, $this->order->fresh()->payment_status);
        $this->assertSame(3, (int) $this->product->fresh()->stock_quantity);
        $this->assertSame(1, (int) $this->coupon->fresh()->used_count);
    }

    public function test_payment_after_cancellation_is_flagged_for_refund_and_not_confirmed(): void
    {
        $this->state()->markFailed($this->order, 'momo', 'T1', 200000, []);
        $result = $this->state()->markPaid($this->order, 'momo', 'T2', 200000, []);

        $this->assertSame(PaymentStateResult::NEEDS_REFUND, $result);
        $this->assertSame(PaymentStatus::CANCELLED, $this->order->fresh()->payment_status);
        $this->assertDatabaseHas('payment_transactions', ['gateway_transaction_id' => 'T2', 'status' => PaymentTransaction::STATUS_NEEDS_REFUND]);
    }

    public function test_cancelling_twice_restores_stock_and_coupon_once(): void
    {
        $cancellation = app(OrderCancellationService::class);

        $this->assertTrue($cancellation->cancel($this->order, 'first'));
        $this->assertFalse($cancellation->cancel($this->order, 'second'));

        $this->assertSame(5, (int) $this->product->fresh()->stock_quantity);
        $this->assertSame(0, (int) $this->coupon->fresh()->used_count);
        $this->assertSame(0, CouponUsage::count());
    }

    public function test_replayed_transaction_is_recorded_once(): void
    {
        $this->state()->markPaid($this->order, 'momo', 'T1', 200000, []);
        $this->state()->markPaid($this->order, 'momo', 'T1', 200000, []);

        $this->assertSame(1, PaymentTransaction::where('order_id', $this->order->id)->count());
    }
}
