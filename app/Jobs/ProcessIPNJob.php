<?php

namespace App\Jobs;

use App\Factories\PaymentGateFactory;
use App\Models\Orders;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessIPNJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        public int $orderId,
        public string $gateway,
        public array $ipnData,
    ) {
    }

    public function handle(PaymentGateFactory $gatewayFactory): void
    {
        $order = Orders::find($this->orderId);

        if (!$order) {
            Log::error('[IPN Job] Order not found', ['orderId' => $this->orderId]);
            return;
        }

        Log::info('[IPN Job] Processing', [
            'orderId' => $this->orderId,
            'gateway' => $this->gateway,
        ]);

        try {
            $gateway = $gatewayFactory->make($this->gateway);
            $gateway->processIpnPayment($order, $this->ipnData);

            Log::info('[IPN Job] Done', ['orderId' => $this->orderId]);
        } catch (\Throwable $e) {
            Log::error('[IPN Job] Failed', [
                'orderId' => $this->orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e; // Để queue retry
        }
    }
}
