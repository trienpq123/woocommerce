<?php

namespace App\Services\Users;

use App\Enums\CouponType;
use App\Enums\PaymentStatus;
use App\Models\AdminNotification;
use App\Models\Coupon;
use App\Models\Orders;
use App\Notifications\OrderConfirmation;
use App\Repositories\Users\Contracts\OrdersRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

class CheckoutService
{
    public function __construct(
        protected OrdersRepositoryInterface $orderRepository,
        protected CouponService $couponService,
        protected ProductService $productService
    ) {}

    public function createOrder(array $data): Orders|Throwable
    {
        DB::beginTransaction();
        try {
            // Re-validate coupon at checkout time (cart might have changed)
            $discountAmount = 0;
            $couponCode = null;
            $couponType = null;
            $appliedCoupon = session('applied_coupon');

            if ($appliedCoupon) {
                $cartItems = collect($data['carts'])->map(fn ($item) => [
                    'product_id' => $item['product_id'],
                    'category_id' => $item['category_id'] ?? null,
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                ])->toArray();

                $validation = $this->couponService->validate(
                    $appliedCoupon['code'],
                    $data['total_amount'],
                    auth()->id(),
                    $cartItems
                );

                if ($validation['valid']) {
                    $couponCode = $appliedCoupon['code'];
                    $discountAmount = $validation['discount'];
                    $couponType = $validation['type'];
                } else {
                    // Coupon no longer valid — clear it and inform user
                    session()->forget('applied_coupon');
                    throw new \Exception('Mã giảm giá "'.$appliedCoupon['code'].'" không còn hợp lệ: '.$validation['message']);
                }
            }

            $shippingFee = ($couponType === CouponType::FREE_SHIP) ? 0 : Coupon::FLAT_SHIPPING_FEE;
            $total = $data['total_amount'] - $discountAmount + $shippingFee;
            $validatedCartItems = $this->validateCartItems($data['carts']);

            $order = $this->orderRepository->create([
                'order_number' => 'ORD-'.uniqid(),
                'user_id' => auth()->id(),
                'name' => $data['full_name'] ?? '',
                'email' => $data['email_address'] ?? '',
                'phone' => $data['phone_number'] ?? '',
                'address' => $this->buildAddress($data),
                'payment_method' => $data['payment_method'] ?? null,
                'payment_status' => PaymentStatus::PROCESS->value,
                'total' => max(0, $total),
                'sub_total' => $data['total_amount'],
                'discount_amount' => $discountAmount,
                'shipping_fee' => $shippingFee,
                'coupon_code' => $couponCode,
                'note' => $data['notes'] ?? '',
            ]);

            if (! $order) {
                throw new \Exception('Failed to create order');
            }

            // Insert order items
            $items = [];
            foreach ($validatedCartItems as $key => $item) {
                $items[$key] = [
                    'product_id' => $item['product_id'],
                    'order_id' => $order->id,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'sub_total' => $item['price'] * $item['quantity'],
                ];

                if (isset($item['variants']) && ! empty($item['variants'])) {
                    $items[$key]['product_variant_id'] = $item['variants']['product_variant_id'];
                }
            }

            $order->orderDetails()->insert($items);

            foreach ($validatedCartItems as $item) {
                $this->productService->decrementStock(
                    $item['_product_model'],
                    $item['_variant_model'] ?? null,
                    $item['quantity']
                );
            }

            // Record coupon usage
            if ($appliedCoupon && $couponCode) {
                $this->couponService->recordUsage($appliedCoupon['id'], $order->id, auth()->id());
                session()->forget('applied_coupon');
            }

            // Load order details for email
            $order->load('orderDetails.product');

            // Send order confirmation email
            if (! empty($order->email)) {
                try {
                    $order->notify(new OrderConfirmation($order));
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Order email failed: '.$e->getMessage());
                }
            }

            // Admin notification
            try {
                AdminNotification::notifyNewOrder($order->id, $order->id);
            } catch (\Throwable) {
            }

            DB::commit();

            return $order;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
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

    private function validateCartItems(array $carts): array
    {
        if (empty($carts)) {
            throw new \InvalidArgumentException('Gio hang dang trong.');
        }

        return collect($carts)->map(function (array $item) {
            $variantId = $item['variants']['product_variant_id'] ?? null;
            $product = $this->productService->getProductById((int) $item['product_id'], $variantId);

            if (! $product) {
                throw new \InvalidArgumentException('Co san pham trong gio hang khong con ton tai hoac da ngung ban.');
            }

            $validation = $this->productService->validatePurchase(
                $product,
                $variantId,
                (int) $item['quantity']
            );

            $item['_product_model'] = $product;
            $item['_variant_model'] = $validation['variant'];

            return $item;
        })->values()->all();
    }
}
