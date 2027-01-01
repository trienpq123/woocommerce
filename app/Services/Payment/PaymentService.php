<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Factories\PaymentGateFactory;
use App\Models\Orders;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private PaymentGateFactory $gatewayFactory) {}

    /**
     * Build URL/Route for payment
     * - COD: confirm immediately → redirect to success
     * - Bank Transfer: redirect to transfer information page
     * - MoMo/VNPay: redirect to gateway URL
     */
    public function buildPaymentGateway(Orders $order): string
    {
        if (! $order->payment_method?->isEnabled()) {
            throw new \InvalidArgumentException('Payment method is disabled.');
        }

        $method = strtolower($order->payment_method->name);

        return match ($method) {
            'cod' => $this->handleCod($order),
            'bank_transfer' => route('payment.bank.info', $order->id),
            default => $this->gatewayFactory->make($method)->buildPaymentUrl($order),
        };
    }

    /**
     * Handle COD payment
     */
    private function handleCod(Orders $order): string
    {
        DB::transaction(function () use ($order) {
            $locked = Orders::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            // A concurrent cancellation must not be turned back into a confirmed order.
            if (! $locked->isAwaitingPayment()) {
                throw new \DomainException('Order is no longer awaiting payment.');
            }

            $locked->update([
                'payment_status' => PaymentStatus::CONFIRM->value,
                'status' => OrderStatus::PROCESS->value,
            ]);
        });
        $order->refresh();

        // Confirmation mail is already sent once by CheckoutService after the order commit.

        return route('order.success', $order->id);
    }

    /**
     * Verify IPN signature
     */
    public function verifyIpnSignature(Orders $order, array $data): bool
    {
        $method = strtolower($order->payment_method->name);

        return match ($method) {
            'cod', 'bank_transfer' => false, // COD/Bank transfer does not have IPN
            default => $this->gatewayFactory->make($method)->verifySignature($data),
        };
    }

    /**
     * Check if gateway supports IPN
     */
    public function supportsIpn(Orders $order): bool
    {
        $method = strtolower($order->payment_method->name);

        return in_array($method, ['momo', 'vnpay']);
    }
}
