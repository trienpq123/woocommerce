<?php

namespace Tests\Concerns;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Orders;
use App\Models\Product;
use App\Models\User;

/**
 * Dữ liệu dùng chung cho test checkout/coupon/payment.
 * Giỏ hàng đặt thẳng vào session (key = product id) để không phụ thuộc Redis.
 */
trait CheckoutFixtures
{
    protected function makeProduct(float $price = 100000, int $stock = 10): Product
    {
        return Product::factory()->create([
            'price' => $price,
            'sale_price' => 0,
            'stock_quantity' => $stock,
            'status' => ProductStatus::PUBLISHED,
        ]);
    }

    /** Một dòng giỏ hàng; $price cho phép giả lập giá bị sửa trong session. */
    protected function cartLine(Product $product, int $quantity = 1, ?float $price = null): array
    {
        return [
            (string) $product->id => [
                'product_id' => $product->id,
                'category_id' => $product->category_id,
                'title' => $product->title,
                'slug' => $product->slug,
                'image' => '',
                'price' => $price ?? (float) $product->price,
                'price_sale' => 0,
                'quantity' => $quantity,
                'has_variants' => false,
            ],
        ];
    }

    protected function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Test Buyer',
            'phone_number' => '0900000000',
            'email_address' => 'buyer@example.com',
            'address' => '1 Test Street',
        ], $overrides);
    }

    /** POST /checkout với giỏ + coupon (tuỳ chọn) đặt sẵn trong session. */
    protected function checkoutAs(User $user, array $cart, $coupon = null)
    {
        $session = ['cart' => $cart];
        if ($coupon) {
            $session['applied_coupon'] = ['code' => $coupon->code, 'id' => $coupon->id];
        }

        return $this->actingAs($user)->withSession($session)->post('/checkout', $this->checkoutPayload());
    }

    protected function makeOrderFor(?User $user, array $attrs = []): Orders
    {
        return Orders::factory()->create(array_merge([
            'user_id' => $user?->id,
            'payment_method' => PaymentMethod::VNPAY->value,
            'payment_status' => PaymentStatus::PROCESS->value,
            'status' => 1,
            'total' => 230000,
            'sub_total' => 200000,
        ], $attrs));
    }
}
