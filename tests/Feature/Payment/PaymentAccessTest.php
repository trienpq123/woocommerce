<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CheckoutFixtures;
use Tests\Concerns\PaymentFixtures;
use Tests\TestCase;

/**
 * COV-02: quyền truy cập các route thanh toán theo đơn.
 *
 * @see T10 SEC-01, SEC-06 (return/fail URL không được ghi trạng thái đơn của người khác)
 */
class PaymentAccessTest extends TestCase
{
    use CheckoutFixtures, PaymentFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureGateways();
    }

    public function test_fail_url_does_not_cancel_another_users_order(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $intruder = User::factory()->create(['role' => 'customer']);
        $order = $this->makeOrderFor($owner);

        $this->actingAs($intruder)->post("/payment/fail/{$order->id}");

        $order->refresh();
        $this->assertSame(PaymentStatus::PROCESS, $order->payment_status);
        $this->assertSame(OrderStatus::PROCESS->value, $order->status->value ?? $order->status);
    }

    public function test_fail_url_does_not_cancel_order_for_guest(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $order = $this->makeOrderFor($owner);

        $this->post("/payment/fail/{$order->id}");

        $this->assertSame(PaymentStatus::PROCESS, $order->fresh()->payment_status);
    }

    public function test_payment_page_of_another_user_is_not_accessible(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $intruder = User::factory()->create(['role' => 'customer']);
        $order = $this->makeOrderFor($owner);

        $response = $this->actingAs($intruder)->get("/payment/{$order->id}");

        $response->assertRedirect(route('index'));
    }

    public function test_bank_transfer_page_of_another_user_is_404(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $intruder = User::factory()->create(['role' => 'customer']);
        $order = $this->makeOrderFor($owner);

        $this->actingAs($intruder)->get("/payment/{$order->id}/bank-transfer")->assertNotFound();
    }

    public function test_submit_payment_of_another_user_does_not_change_method(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $intruder = User::factory()->create(['role' => 'customer']);
        $order = $this->makeOrderFor($owner);
        $method = $order->payment_method;

        $this->actingAs($intruder)->post("/payment/{$order->id}", ['payment_method' => 1]);

        $this->assertEquals($method, $order->fresh()->payment_method);
    }
}
