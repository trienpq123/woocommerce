<?php

namespace App\Factories;

use App\Services\Payment\Contract\PaymentInterface;
use App\Services\Payment\MoMoService;
use App\Services\Payment\VNPayService;

class PaymentGateFactory
{
    public function make(string $paymentMethod): PaymentInterface
    {
        return match ($paymentMethod) {
            'momo' => app(MoMoService::class),
            'vnpay' => app(VNPayService::class),
            default => throw new \InvalidArgumentException("Payment gateway '{$paymentMethod}' not supported"),
        };
    }
}
