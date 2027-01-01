<?php

namespace Tests\Feature\Payment;

use App\Enums\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CheckoutFixtures;
use Tests\TestCase;

class EnabledPaymentMethodsTest extends TestCase
{
    use CheckoutFixtures, RefreshDatabase;

    public function test_cod_only_rejects_disallowed_gateway_and_its_direct_callback(): void
    {
        config(['payment.enabled_methods' => ['cod']]);
        $user = User::factory()->create();
        $order = $this->makeOrderFor($user, ['payment_method' => null]);

        $this->assertSame([PaymentMethod::COD], PaymentMethod::enabledCases());
        $this->actingAs($user)->postJson(route('payment.submit', $order->id), ['payment_method' => PaymentMethod::MOMO->value])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->actingAs($user)->get(route('payment.bank.info', $order->id))->assertNotFound();
        $this->postJson('/payment/momo/ipn', [])->assertNotFound();
        $this->get('/payment/vnpay/ipn')->assertNotFound();
        $this->assertNull($order->fresh()->payment_method);
    }
}
