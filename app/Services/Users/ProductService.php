<?php

namespace App\Services\Users;

use App\Enums\ProductStatus;
use App\Enums\ProductStockStatus;
use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductVariants;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    public function __construct() {}

    public function findBySlug(string $slug): ?Product
    {
        return Product::with([
            'category',
            'comboItems',
            'attributes',
            'attributeValues',
            'productVariants.attributeValues.attribute',
            'specs',
        ])->where('slug', $slug)->first();
    }

    public function getRelatedProducts(Product $product, int $limit = 4): Collection
    {
        return Product::query()
            ->where('status', ProductStatus::PUBLISHED)
            ->where('id', '!=', $product->id)
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function getProductVariants(int $productId): Collection
    {
        return ProductVariants::query()
            ->where('product_id', $productId)
            ->with('attributeValues.attribute')
            ->get();
    }

    public function getProductAttributes(int $productId): Collection
    {
        return Attribute::whereHas('products', function ($query) use ($productId) {
            $query->where('product_id', $productId);
        })->with('attributeValues')->get();
    }

    public function getProductById(int $productId, ?int $productVariantId = null): ?Product
    {
        $product = Product::with('productVariants.attributeValues.attribute')->find($productId);

        if (! $product || ! $product->isPublished()) {
            return null;
        }

        return $product;
    }

    public function hasVariants(Product $product): bool
    {
        return $product->relationLoaded('productVariants')
            ? $product->productVariants->isNotEmpty()
            : $product->productVariants()->exists();
    }

    public function findSelectedVariant(Product $product, ?int $productVariantId): ?ProductVariants
    {
        if (! $productVariantId) {
            return null;
        }

        return $product->relationLoaded('productVariants')
            ? $product->productVariants->firstWhere('id', $productVariantId)
            : $product->productVariants()->with('attributeValues.attribute')->find($productVariantId);
    }

    public function getAvailableStock(Product $product, ?ProductVariants $variant = null): ?int
    {
        if ($variant) {
            return max(0, (int) $variant->stock);
        }

        if ($this->hasVariants($product)) {
            return null;
        }

        $stockQuantity = (int) ($product->stock_quantity ?? 0);
        if ($stockQuantity > 0) {
            return $stockQuantity;
        }

        // stock_status is not cast on Product: compare against the raw value as well as the enum.
        $stockStatus = $product->stock_status instanceof ProductStockStatus
            ? $product->stock_status
            : ProductStockStatus::tryFrom((string) $product->stock_status);

        return $stockStatus === ProductStockStatus::OUT_OF_STOCK ? 0 : null;
    }

    public function validatePurchase(Product $product, ?int $productVariantId, int $quantity): array
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('So luong san pham khong hop le.');
        }

        $variant = $this->findSelectedVariant($product, $productVariantId);

        if ($productVariantId && ! $variant) {
            throw new \InvalidArgumentException('Phien ban san pham khong hop le.');
        }

        if ($this->hasVariants($product) && ! $variant) {
            throw new \InvalidArgumentException('San pham nay co nhieu phien ban. Vui long chon phien ban truoc khi dat mua.');
        }

        $availableStock = $this->getAvailableStock($product, $variant);

        if ($availableStock === 0) {
            throw new \InvalidArgumentException('San pham hien da het hang.');
        }

        if ($availableStock !== null && $quantity > $availableStock) {
            throw new \InvalidArgumentException("So luong vuot qua ton kho hien tai. Chi con {$availableStock} san pham.");
        }

        return [
            'product' => $product,
            'variant' => $variant,
            'available_stock' => $availableStock,
        ];
    }

    /**
     * Effective unit price: sale_price when it is set and lower than price, otherwise price.
     * Shared by the cart (display) and checkout (authoritative server-side pricing).
     */
    public function getEffectivePrice(Product $product, ?ProductVariants $variant = null): float
    {
        $basePrice = (float) ($variant ? ($variant->price ?? 0) : ($product->price ?? 0));
        $salePrice = (float) ($variant ? ($variant->sale_price ?? 0) : ($product->sale_price ?? 0));

        return ($salePrice > 0 && $salePrice < $basePrice) ? $salePrice : $basePrice;
    }

    /**
     * Re-read the given products and all their variants with a row lock (SELECT ... FOR UPDATE).
     *
     * Must be called inside a DB transaction. Rows are locked in ascending id order
     * (products first, then variants) so concurrent checkouts cannot deadlock each other.
     * Each returned product has its `productVariants` relation set to the locked variants.
     *
     * @param  array<int>  $productIds
     * @return \Illuminate\Support\Collection<int, Product> keyed by product id
     */
    public function lockProductsForCheckout(array $productIds): \Illuminate\Support\Collection
    {
        $productIds = collect($productIds)->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $variants = ProductVariants::query()
            ->whereIn('product_id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->groupBy('product_id');

        foreach ($products as $product) {
            $product->setRelation('productVariants', $variants->get($product->id, new Collection));
        }

        return $products;
    }

    /**
     * Decrement stock with a conditional UPDATE (WHERE stock >= quantity) so stock can never go
     * negative and concurrent updates cannot be lost. Throws when the row no longer has enough stock.
     * Expected to run inside the checkout transaction on rows locked by lockProductsForCheckout().
     */
    public function decrementStock(Product $product, ?ProductVariants $variant, int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('So luong san pham khong hop le.');
        }

        if ($variant) {
            $affected = ProductVariants::query()
                ->whereKey($variant->id)
                ->where('stock', '>=', $quantity)
                ->decrement('stock', $quantity);

            if ($affected === 0) {
                throw new \InvalidArgumentException('San pham hien khong du ton kho.');
            }

            $variant->stock = (int) $variant->stock - $quantity;
            $variant->syncOriginalAttribute('stock');

            $product->update([
                'stock_status' => $product->productVariants()->where('stock', '>', 0)->exists()
                    ? ProductStockStatus::IN_STOCK->value
                    : ProductStockStatus::OUT_OF_STOCK->value,
            ]);

            return;
        }

        $availableStock = $this->getAvailableStock($product);
        if ($availableStock === null) {
            // Stock is not tracked for this product.
            return;
        }

        $affected = Product::query()
            ->whereKey($product->id)
            ->where('stock_quantity', '>=', $quantity)
            ->decrement('stock_quantity', $quantity);

        if ($affected === 0) {
            throw new \InvalidArgumentException('San pham hien khong du ton kho.');
        }

        $remainingStock = (int) Product::query()->whereKey($product->id)->value('stock_quantity');
        $product->update([
            'stock_quantity' => $remainingStock,
            'stock_status' => $remainingStock > 0
                ? ProductStockStatus::IN_STOCK->value
                : ProductStockStatus::OUT_OF_STOCK->value,
        ]);
    }
}
