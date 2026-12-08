<?php

namespace Tests\Feature\Payment;

use App\Enums\PaymentStatus;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CheckoutFixtures;
use Tests\Concerns\PaymentFixtures;
use Tests\TestCase;

/**
 * COV-05: IPN và return URL của VNPay.
 *
 * @see T10 SEC-01 (return với TxnRef của đơn khác), SEC-07, SEC-18, FEAT-09 (IPN nhận GET)
 */
class VnpayIpnTest extends TestCase
{
    use CheckoutFixtures, PaymentFixtures, RefreshDatabase;

    private User $user;

    private $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureGateways();
        $this->user = User::factory()->create(['role' => 'customer']);
        $this->order = $this->makeOrderFor($this->user, ['total' => 230000]);
    }

    /** IPN hiện nhận POST; T10 đổi sang GET (FEAT-09). Test chấp nhận cả hai. */
    private function sendIpn(array $params)
    {
        $methods = Route::getRoutes()->getByName('payment.vnpay.ipn')->methods();

        return in_array('GET', $methods, true)
            ? $this->getJson('/payment/vnpay/ipn?'.http_build_query($params))
            : $this->postJson('/payment/vnpay/ipn', $params);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $params = $this->signedVnpay($this->vnpayTxnRef($this->order), 230000);
        $params['vnp_SecureHash'] = 'forged';

        $this->sendIpn($params)->assertJsonPath('RspCode', '97');

        $this->assertSame(PaymentStatus::PROCESS, $this->order->fresh()->payment_status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_valid_ipn_confirms_order(): void
    {
        $this->sendIpn($this->signedVnpay($this->vnpayTxnRef($this->order), 230000))
            ->assertJsonPath('RspCode', '00');

        $this->assertSame(PaymentStatus::CONFIRM, $this->order->fresh()->payment_status);
        $this->assertSame(1, PaymentTransaction::where('order_id', $this->order->id)->where('status', 'paid')->count());
    }

    public function test_replayed_ipn_does_not_create_duplicate_transaction(): void
    {
        $params = $this->signedVnpay($this->vnpayTxnRef($this->order), 230000);

        $this->sendIpn($params);
        $this->sendIpn($params);
        $this->sendIpn($params);

        $this->assertSame(1, PaymentTransaction::where('order_id', $this->order->id)->count());
    }

    public function test_ipn_with_amount_mismatch_is_rejected(): void
    {
        $this->sendIpn($this->signedVnpay($this->vnpayTxnRef($this->order), 1000));

        $this->assertSame(PaymentStatus::PROCESS, $this->order->fresh()->payment_status);
        $this->assertSame(0, PaymentTransaction::where('order_id', $this->order->id)->where('status', 'paid')->count());
    }

    /**
     * Kẻ tấn công có chữ ký hợp lệ của đơn A (đơn nhỏ) mang return URL sang xác nhận đơn B (đơn lớn).
     *
     * @see T10 SEC-01
     */
    public function test_return_url_with_txnref_of_another_order_does_not_confirm_current_order(): void
    {
        $cheap = $this->makeOrderFor($this->user, ['total' => 10000]);
        $params = $this->signedVnpay($this->vnpayTxnRef($cheap), 10000);

        $this->actingAs($this->user)->get("/payment/success/{$this->order->id}?".http_build_query($params));

        $this->assertSame(PaymentStatus::PROCESS, $this->order->fresh()->payment_status);
        $this->assertSame(0, PaymentTransaction::where('order_id', $this->order->id)->where('status', 'paid')->count());
    }

    public function test_return_url_with_amount_mismatch_does_not_confirm_order(): void
    {
        $params = $this->signedVnpay($this->vnpayTxnRef($this->order), 1000);

        $this->actingAs($this->user)->get("/payment/success/{$this->order->id}?".http_build_query($params));

        $this->assertSame(PaymentStatus::PROCESS, $this->order->fresh()->payment_status);
    }
}
