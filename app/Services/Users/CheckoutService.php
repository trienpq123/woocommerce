<?php

namespace App\Services\Users;

use App\Enums\CouponType;
use App\Enums\PaymentStatus;
use App\Models\AdminNotification;
use App\Models\Coupon;
use App\Models\Orders;
use App\Models\Product;
use App\Models\ProductVariants;
use App\Notifications\OrderConfirmation;
use App\Repositories\Users\Contracts\OrdersRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CheckoutService
{
    /**
     * Exception code thrown when the applied coupon is no longer usable.
     * The caller should drop the coupon from the session.
     */
    public const ERR_COUPON_INVALID = 1001;

    public function __construct(
        protected OrdersRepositoryInterface $orderRepository,
        protected CouponService $couponService,
        protected ProductService $productService
    ) {}

    /**
     * Create an order from the cart.
     *
     * Prices, sub total, discount and total are computed on the server from rows locked inside the
     * transaction; any `price` / `total_amount` coming from the cart or the caller is ignored.
     * Side effects (mail, admin notification) run only after the transaction commits.
     *
     * @param  array  $data  validated checkout form + `carts` (+ optional `user_id`, defaults to the authenticated user)
     * @param  array|null  $appliedCoupon  ['code' => ..., 'id' => ...] as stored by the coupon apply endpoint
     */
    public function createOrder(array $data, ?array $appliedCoupon = null): Orders
    {
        $userId = $data['user_id'] ?? auth()->id();
        // Backward compatible fallback; the controller passes the applied coupon explicitly.
        $appliedCoupon ??= session('applied_coupon');

        return DB::transaction(function () use ($data, $appliedCoupon, $userId) {
            // Lock order is always: coupon row first, then products (ascending id), then variants.
            if (! empty($appliedCoupon['code'])) {
                $this->assertCouponStillUsable((string) $appliedCoupon['code']);
            }

            $lines = $this->validateCartItems($data['carts'] ?? []);
            $subTotal = (float) array_sum(array_column($lines, 'sub_total'));

            $discountAmount = 0.0;
            $shippingFee = Coupon::FLAT_SHIPPING_FEE;
            $coupon = null;

            if (! empty($appliedCoupon['code'])) {
                $couponItems = array_map(fn (array $line) => [
                    'product_id' => $line['product_id'],
                    'category_id' => $line['category_id'],
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                ], $lines);

                $validation = $this->couponService->validate(
                    (string) $appliedCoupon['code'],
                    $subTotal,
                    $userId,
                    $couponItems,
                    lock: true
                );

                if (! $validation['valid']) {
                    throw new \RuntimeException(
                        'Mã giảm giá "'.$appliedCoupon['code'].'" không còn hợp lệ: '.$validation['message'],
                        self::ERR_COUPON_INVALID
                    );
                }

                $coupon = $validation['coupon'];

                if ($coupon->type === CouponType::FREE_SHIP) {
                    // The benefit of free_ship is the waived shipping fee, not a discount on goods.
                    $shippingFee = 0;
                } else {
                    $discountAmount = min((float) $validation['discount'], $subTotal);
                }
            }

            $total = max(0, $subTotal - $discountAmount + $shippingFee);

            $order = $this->orderRepository->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $userId,
                'name' => $data['full_name'] ?? '',
                'email' => $data['email_address'] ?? '',
                'phone' => $data['phone_number'] ?? '',
                'address' => $this->buildAddress($data),
                'payment_method' => $data['payment_method'] ?? null,
                'payment_status' => PaymentStatus::PROCESS->value,
                'total' => $total,
                'sub_total' => $subTotal,
                'discount_amount' => $discountAmount,
                'shipping_fee' => $shippingFee,
                'coupon_code' => $coupon?->code,
                'note' => $data['notes'] ?? '',
            ]);

            if (! $order) {
                throw new \RuntimeException('Failed to create order');
            }

            $items = array_map(fn (array $line) => [
                'product_id' => $line['product_id'],
                'product_variant_id' => $line['variant']?->id,
                'product_name' => $line['product']->title,
                'variant_name' => $line['variant']?->name ?: null,
                'order_id' => $order->id,
                'quantity' => $line['quantity'],
                'price' => $line['price'],
                'sub_total' => $line['sub_total'],
            ], $lines);

            $order->orderDetails()->insert($items);

            foreach ($lines as $line) {
                $this->productService->decrementStock($line['product'], $line['variant'], $line['quantity']);
            }

            if ($coupon) {
                try {
                    $this->couponService->recordUsage($coupon->id, $order->id, $userId);
                } catch (\RuntimeException $e) {
                    throw new \RuntimeException(
                        'Mã giảm giá "'.$coupon->code.'" không còn hợp lệ: '.$e->getMessage(),
                        self::ERR_COUPON_INVALID,
                        $e
                    );
                }
            }

            DB::afterCommit(fn () => $this->dispatchOrderPlacedSideEffects($order));

            return $order;
        }, 3);
    }

    /**
     * Early, subtotal independent check on the locked coupon row (exists, active, in date, not exhausted).
     */
    private function assertCouponStillUsable(string $code): void
    {
        $coupon = Coupon::query()->where('code', strtoupper($code))->lockForUpdate()->first();

        if (! $coupon || ! $coupon->isValid()) {
            throw new \RuntimeException(
                'Mã giảm giá "'.$code.'" không còn hợp lệ: '.($coupon
                    ? 'Mã giảm giá đã hết hạn hoặc không còn hiệu lực.'
                    : 'Mã giảm giá không tồn tại.'),
                self::ERR_COUPON_INVALID
            );
        }
    }

    /**
     * Mail + admin notification. Runs after commit; failures must never affect the order.
     */
    private function dispatchOrderPlacedSideEffects(Orders $order): void
    {
        $order->load('orderDetails.product');

        if (! empty($order->email)) {
            try {
                $order->notify(new OrderConfirmation($order));
            } catch (\Throwable $e) {
                Log::warning('Order email failed: '.$e->getMessage());
            }
        }

        try {
            AdminNotification::notifyNewOrder($order->id, $order->id);
        } catch (\Throwable $e) {
            Log::warning('Admin order notification failed: '.$e->getMessage());
        }
    }

    /**
     * ORD-yymmdd-XXXXXXXX (8 random [A-Z0-9]); not sequential, so it cannot be guessed from another
     * order. orders.order_number is unique in the DB; retry on the (very unlikely) collision.
     */
    private function generateOrderNumber(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $number = 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(8));

            if (! Orders::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        throw new \RuntimeException('Could not generate a unique order number.');
    }

    private function buildAddress(array $data): string
    {
        $parts = array_filter([
            $data['address'] ?? '',
            $data['ward_name'] ?? '',
            $data['district_name'] ?? '',
            $data['province_name'] ?? '',
        ]);

        return implode(', ', $parts);
    }

    /**
     * Lock the products/variants of the cart, validate stock on the locked rows and price every
     * line from the DB. Only product_id, variant id and quantity are taken from the cart.
     *
     * @return array<int, array{product_id:int, category_id:?int, product:Product, variant:?ProductVariants, quantity:int, price:float, sub_total:float}>
     */
    private function validateCartItems(array $carts): array
    {
        if (empty($carts)) {
            throw new \InvalidArgumentException('Gio hang dang trong.');
        }

        $products = $this->productService->lockProductsForCheckout(
            array_map(fn ($item) => (int) ($item['product_id'] ?? 0), $carts)
        );

        return collect($carts)->map(function (array $item) use ($products) {
            $productId = (int) ($item['product_id'] ?? 0);
            $variantId = isset($item['variants']['product_variant_id'])
                ? (int) $item['variants']['product_variant_id']
                : null;
            $quantity = (int) ($item['quantity'] ?? 0);

            $product = $products->get($productId);
            if (! $product || ! $product->isPublished()) {
                throw new \InvalidArgumentException('Co san pham trong gio hang khong con ton tai hoac da ngung ban.');
            }

            $validation = $this->productService->validatePurchase($product, $variantId, $quantity);
            $variant = $validation['variant'];
            $price = $this->productService->getEffectivePrice($product, $variant);

            return [
                'product_id' => $product->id,
                'category_id' => $product->category_id,
                'product' => $product,
                'variant' => $variant,
                'quantity' => $quantity,
                'price' => $price,
                'sub_total' => $price * $quantity,
            ];
        })->values()->all();
    }
}
