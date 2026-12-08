<?php

namespace Tests\Feature\Payment;

use App\Enums\PaymentStatus;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CheckoutFixtures;
use Tests\Concerns\PaymentFixtures;
use Tests\TestCase;

/**
 * COV-03: IPN MoMo (queue sync trong test nên job chạy ngay).
 *
 * @see T10 SEC-06, SEC-17, SEC-19, ARCH-05
 */
class MomoIpnTest extends TestCase
{
    use CheckoutFixtures, PaymentFixtures, RefreshDatabase;

    private $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureGateways();
        $this->order = $this->makeOrderFor(User::factory()->create(), ['total' => 230000]);
    }

    public function test_invalid_signature_is_rejected_with_400(): void
    {
        $data = $this->signedMomoIpn($this->order, 230000);
        $data['signature'] = 'forged';

        $this->postJson('/payment/momo/ipn', $data)->assertStatus(400);

        $this->assertSame(PaymentStatus::PROCESS, $this->order->fresh()->payment_status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_unknown_order_is_rejected_with_400(): void
    {
        $other = $this->order->replicate();
        $other->order_number = 'ORD-NOT-EXIST';
        $data = $this->signedMomoIpn($other, 230000);

        $this->postJson('/payment/momo/ipn', $data)->assertStatus(400);
    }

    public function test_valid_ipn_confirms_order_once(): void
    {
        $data = $this->signedMomoIpn($this->order, 230000);

        $this->postJson('/payment/momo/ipn', $data)->assertOk();

        $this->assertSame(PaymentStatus::CONFIRM, $this->order->fresh()->payment_status);
        $this->assertSame(1, PaymentTransaction::where('order_id', $this->order->id)->where('status', 'paid')->count());
    }

    public function test_replayed_ipn_does_not_create_duplicate_transaction(): void
    {
        $data = $this->signedMomoIpn($this->order, 230000);

        $this->postJson('/payment/momo/ipn', $data)->assertOk();
        $this->postJson('/payment/momo/ipn', $data)->assertOk();
        $this->postJson('/payment/momo/ipn', $data)->assertOk();

        $this->assertSame(1, PaymentTransaction::where('order_id', $this->order->id)->count());
    }

    public function test_ipn_with_amount_different_from_order_total_is_rejected(): void
    {
        // Chữ ký hợp lệ nhưng số tiền (1.000đ) khác tổng đơn (230.000đ)
        $data = $this->signedMomoIpn($this->order, 1000);

        $this->postJson('/payment/momo/ipn', $data);

        $this->assertSame(PaymentStatus::PROCESS, $this->order->fresh()->payment_status);
        $this->assertSame(0, PaymentTransaction::where('order_id', $this->order->id)->where('status', 'paid')->count());
    }

    public function test_empty_secret_key_does_not_accept_forged_signature(): void
    {
        config(['payment.momo.secret_key' => '']);
        $data = $this->signedMomoIpn($this->order, 230000, secret: '');

        $this->postJson('/payment/momo/ipn', $data);

        $this->assertSame(PaymentStatus::PROCESS, $this->order->fresh()->payment_status);
    }
}
