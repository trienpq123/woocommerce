<?php

namespace App\Services\Users;

use App\Models\Product;
use App\Models\ProductVariants;
use Illuminate\Support\Facades\Redis;

class CartService
{
    private array $carts = [];

    /** TTL for cart in Redis: 7 days */
    private int $ttl = 604800;

    public function __construct(
        private readonly ProductService $productService,
    ) {
        $this->carts = $this->getCart();
    }

    // ─── Storage helpers ────────────────────────────────────────────────────────

    private function storageKey(): string
    {
        if (auth()->check()) {
            return 'cart:user:'.auth()->id();
        }

        return 'cart:session:'.session()->getId();
    }

    private function useRedis(): bool
    {
        try {
            return config('cache.default') === 'redis'
                || config('database.redis.default.host') !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    private function readStorage(): array
    {
        if ($this->useRedis()) {
            try {
                $data = Redis::get($this->storageKey());

                return $data ? json_decode($data, true) : [];
            } catch (\Throwable) {
                // fallback to session
            }
        }

        return session()->get('cart', []);
    }

    private function writeStorage(array $cart): void
    {
        if ($this->useRedis()) {
            try {
                Redis::setex($this->storageKey(), $this->ttl, json_encode($cart));

                return;
            } catch (\Throwable) {
                // fallback to session
            }
        }

        session()->put('cart', $cart);
    }

    private function deleteStorage(): void
    {
        if ($this->useRedis()) {
            try {
                Redis::del($this->storageKey());

                return;
            } catch (\Throwable) {
            }
        }

        session()->forget('cart');
    }

    // ─── Public API ─────────────────────────────────────────────────────────────

    public function addCart(Product $product, int $quantity, ?ProductVariants $variant = null): array
    {
        $cart = $this->getCart();
        $cartKey = $this->getKeyCart($product->toArray(), $variant?->id);
        $nextQuantity = $quantity + (($cart[$cartKey]['quantity'] ?? 0));

        $this->productService->validatePurchase($product, $variant?->id, $nextQuantity);

        if (isset($cart[$cartKey])) {
            $cart[$cartKey]['quantity'] += $quantity;
        } else {
            // Effective price: use sale_price if set and > 0, else price
            $basePrice = $variant ? ($variant->price ?? 0) : ($product->price ?? 0);
            $baseSalePrice = $variant ? ($variant->sale_price ?? 0) : ($product->sale_price ?? 0);
            $effectivePrice = ($baseSalePrice > 0 && $baseSalePrice < $basePrice) ? $baseSalePrice : $basePrice;

            $image = getImageUrl($variant?->image ?: ($product->image[0] ?? null));

            $cart[$cartKey] = [
                'product_id' => $product->id,
                'category_id' => $product->category_id,
                'title' => $product->title,
                'slug' => $product->slug,
                'image' => $image,
                'price' => $effectivePrice,
                'price_sale' => $baseSalePrice,
                'quantity' => $quantity,
                'has_variants' => $this->productService->hasVariants($product),
            ];

            if ($variant) {
                $cart[$cartKey]['variants'] = [
                    'product_variant_id' => $variant->id,
                    'attributes' => $variant->name,
                ];
            }
        }

        $this->carts = $cart;
        $this->writeStorage($cart);

        return $cart;
    }

    public function getCart(): array
    {
        return $this->readStorage();
    }

    public function getCartKey(string $cartKey): mixed
    {
        return $this->carts[$cartKey] ?? null;
    }

    public function clearCart(): void
    {
        $this->carts = [];
        $this->deleteStorage();
    }

    public function removeCart(string $cartKey): void
    {
        unset($this->carts[$cartKey]);
        $this->writeStorage($this->carts);
    }

    public function updateCart(array $data): void
    {
        if (empty($data)) {
            throw new \Exception('Dữ liệu giỏ hàng không hợp lệ');
        }

        $differenceKeys = $this->getDifferenceCarts($data);
        foreach ($differenceKeys as $key) {
            $this->removeCart($key);
        }

        foreach ($data as $cartKey => $cartItem) {
            if (isset($this->carts[$cartKey])) {
                $quantity = (int) ($cartItem['quantity'] ?? 0);
                $currentItem = $this->carts[$cartKey];
                $product = $this->productService->getProductById(
                    (int) $currentItem['product_id'],
                    $currentItem['variants']['product_variant_id'] ?? null
                );

                if (! $product) {
                    throw new \InvalidArgumentException('San pham trong gio hang khong con ton tai.');
                }

                $this->productService->validatePurchase(
                    $product,
                    $currentItem['variants']['product_variant_id'] ?? null,
                    $quantity
                );

                $this->carts[$cartKey]['quantity'] = $quantity;
            }
        }

        $this->writeStorage($this->carts);
    }

    public function getDifferenceCarts(array $data): array
    {
        return array_diff(array_keys($this->carts), array_keys($data));
    }

    public function getKeyCart(array $product, ?int $variantId = null): string
    {
        return $variantId ? "{$product['id']}-{$variantId}" : (string) $product['id'];
    }

    public function getTotalAmount(): float|int
    {
        $total = 0;
        foreach ($this->getCart() as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        return $total;
    }
}
