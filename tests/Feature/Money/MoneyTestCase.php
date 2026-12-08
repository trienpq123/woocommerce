<?php

namespace Tests\Feature\Money;

use App\Enums\CouponType;
use App\Enums\PaymentMethod;
use App\Enums\ProductStatus;
use App\Enums\ProductStockStatus;
use App\Models\Coupon;
use App\Models\Orders;
use App\Models\Product;
use App\Models\User;
use App\Services\Users\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class MoneyTestCase extends TestCase
{
    use RefreshDatabase;

    protected function makeProduct(array $attributes = []): Product
    {
        return Product::factory()->create(array_merge([
            'price' => 100000,
            'sale_price' => 0,
            'stock_quantity' => 10,
            'stock_status' => ProductStockStatus::IN_STOCK,
            'status' => ProductStatus::PUBLISHED,
            'category_id' => null,
        ], $attributes));
    }

    protected function makeCoupon(array $attributes = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'MONEY'.strtoupper(substr(md5((string) microtime(true).random_int(0, PHP_INT_MAX)), 0, 6)),
            'type' => CouponType::PERCENT->value,
            'value' => 10,
            'min_order_amount' => 0,
            'max_discount' => null,
            'usage_limit' => null,
            'used_count' => 0,
            'per_user_limit' => 0, // 0 = unlimited (column is NOT NULL)
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
        ], $attributes));
    }

    /**
     * Cart line as stored by CartService (price is client-side data and must be ignored by checkout).
     */
    protected function cartLine(Product $product, int $quantity, ?float $price = null, ?int $variantId = null): array
    {
        $line = [
            'product_id' => $product->id,
            'category_id' => $product->category_id,
            'title' => $product->title,
            'price' => $price ?? (float) $product->price,
            'quantity' => $quantity,
        ];

        if ($variantId) {
            $line['variants'] = ['product_variant_id' => $variantId, 'attributes' => 'v'];
        }

        return $line;
    }

    protected function checkout(User $user, array $carts, ?Coupon $coupon = null): Orders
    {
        return app(CheckoutService::class)->createOrder([
            'user_id' => $user->id,
            'full_name' => 'Money Buyer',
            'phone_number' => '0900000000',
            'email_address' => 'buyer@example.com',
            'address' => '1 Money Street',
            'payment_method' => PaymentMethod::COD->value,
            'carts' => $carts,
            // Deliberately bogus: the service must not trust a caller supplied total.
            'total_amount' => 1,
        ], $coupon ? ['code' => $coupon->code, 'id' => $coupon->id] : null);
    }
}
