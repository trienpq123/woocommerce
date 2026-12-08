<?php

namespace App\Services\Users;

use App\Contracts\CancelsOrders;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStockStatus;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Orders;
use App\Models\Product;
use App\Models\ProductVariants;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Cancels an order exactly once: order status, stock and coupon are restored in one transaction.
 *
 * Idempotency comes from the order row lock + status check: a second call sees the order already
 * cancelled and does nothing, so stock and coupon are never restored twice.
 *
 * Lock order (same as checkout to avoid deadlocks): order → coupons → products → variants.
 */
class OrderCancellationService implements CancelsOrders
{
    public function __construct(protected ProductService $productService) {}

    /**
     * Cancel the order in its own transaction (nested calls become a savepoint).
     *
     * @param  array<PaymentStatus>  $cancellableFrom  payment statuses allowed to be cancelled
     * @return bool true when this call cancelled the order, false when nothing changed
     */
    public function cancel(Orders|int $order, string $reason = '', array $cancellableFrom = [PaymentStatus::PROCESS]): bool
    {
        $orderId = $order instanceof Orders ? $order->id : $order;

        $cancelled = DB::transaction(function () use ($orderId, $reason, $cancellableFrom) {
            $locked = Orders::query()->whereKey($orderId)->lockForUpdate()->first();

            return $locked ? $this->cancelLocked($locked, $reason, $cancellableFrom) : false;
        }, 3);

        if ($cancelled && $order instanceof Orders) {
            $order->refresh();
        }

        return $cancelled;
    }

    /**
     * Cancel an order row that the caller already locked inside an open transaction.
     *
     * @param  array<PaymentStatus>  $cancellableFrom
     */
    public function cancelLocked(Orders $order, string $reason = '', array $cancellableFrom = [PaymentStatus::PROCESS]): bool
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('cancelLocked() must run inside a transaction on a locked order row.');
        }

        if ($order->status !== OrderStatus::PROCESS
            || $order->payment_status === PaymentStatus::CANCELLED
            || ! in_array($order->payment_status, $cancellableFrom, true)) {
            return false;
        }

        $this->releaseCoupons($order);
        $this->restock($order);

        $order->update([
            'payment_status' => PaymentStatus::CANCELLED->value,
            'status' => OrderStatus::CANCEL->value,
        ]);

        Log::info('[Order] Cancelled', ['order' => $order->id, 'reason' => $reason]);

        return true;
    }

    /**
     * Remove the coupon usages of the order and give the uses back (used_count never goes below 0).
     */
    private function releaseCoupons(Orders $order): void
    {
        $usages = CouponUsage::query()->where('order_id', $order->id)->get();

        if ($usages->isEmpty()) {
            return;
        }

        Coupon::withTrashed()
            ->whereIn('id', $usages->pluck('coupon_id')->unique()->sort()->values())
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($usages as $usage) {
            $deleted = CouponUsage::query()->whereKey($usage->id)->delete();

            if ($deleted > 0) {
                Coupon::withTrashed()
                    ->whereKey($usage->coupon_id)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }
        }
    }

    /**
     * Put the ordered quantities back. Mirrors ProductService::decrementStock(): variant lines restore
     * the variant stock; simple products restore stock_quantity only when stock is tracked.
     */
    private function restock(Orders $order): void
    {
        $details = $order->orderDetails()->get(['product_id', 'product_variant_id', 'quantity']);

        if ($details->isEmpty()) {
            return;
        }

        $productIds = $details->pluck('product_id')->filter()->unique()->sort()->values();
        $variantIds = $details->pluck('product_variant_id')->filter()->unique()->sort()->values();

        $products = Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $variants = $variantIds->isEmpty()
            ? collect()
            : ProductVariants::query()->whereIn('id', $variantIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $lines = $details->groupBy(fn ($d) => $d->product_id.':'.($d->product_variant_id ?? 0));

        foreach ($lines as $group) {
            $first = $group->first();
            $quantity = (int) $group->sum('quantity');
            $product = $products->get($first->product_id);

            if ($quantity < 1 || ! $product) {
                continue;
            }

            $variant = $first->product_variant_id ? $variants->get($first->product_variant_id) : null;

            if ($first->product_variant_id) {
                if (! $variant) {
                    continue;
                }

                ProductVariants::query()->whereKey($variant->id)->increment('stock', $quantity);
                $product->update(['stock_status' => ProductStockStatus::IN_STOCK->value]);

                continue;
            }

            // Untracked stock (product with variants, or no quantity and not marked out of stock) was never decremented.
            if ($this->productService->getAvailableStock($product) === null) {
                continue;
            }

            Product::query()->whereKey($product->id)->increment('stock_quantity', $quantity);
            $product->update(['stock_status' => ProductStockStatus::IN_STOCK->value]);
        }
    }
}
