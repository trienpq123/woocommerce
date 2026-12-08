<?php

namespace App\Contracts;

use App\Models\Orders;

/**
 * Shared entry point for cancelling an order (admin and storefront).
 *
 * Implementations must be idempotent: cancelling an already cancelled order is a no-op.
 * They may be called inside an outer DB transaction.
 */
interface CancelsOrders
{
    public function cancel(Orders $order, string $reason): void;
}
