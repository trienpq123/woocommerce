<?php

namespace App\Services\Admin;

use App\Contracts\CancelsOrders;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Orders;
use Illuminate\Support\Facades\DB;

/**
 * Temporary minimal implementation of CancelsOrders: only flips the status.
 *
 * TODO(T10): bind App\Services\Users\OrderCancellationService instead; this class does NOT restock.
 */
class StatusOnlyOrderCanceller implements CancelsOrders
{
    public function cancel(Orders $order, string $reason): void
    {
        DB::transaction(function () use ($order) {
            $locked = Orders::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === OrderStatus::CANCEL) {
                return;
            }

            $locked->status = OrderStatus::CANCEL;
            if ($locked->payment_status === PaymentStatus::PROCESS) {
                $locked->payment_status = PaymentStatus::CANCELLED;
            }
            $locked->save();

            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
