<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Factories\PaymentGateFactory;
use App\Models\Orders;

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
        $order->update([
            'payment_status' => PaymentStatus::CONFIRM->value,
            'status' => OrderStatus::PROCESS->value,
        ]);

        // Dispatch to job orderconfirmation
        \App\Jobs\OrderConfirmationJob::dispatch($order);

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
