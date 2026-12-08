<?php

namespace App\Services\Admin;

use App\Enums\ProductTypes;
use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductVariants;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProductService
{
    // storage/product
    const FOLDER_UPLOAD_IMAGE = 'product';

    protected $productRepo;

    public function __construct(
        ProductRepositoryInterface $productRepo,
    ) {
        $this->productRepo = $productRepo;
    }

    public function getAll(array $filter = [], ?int $perPage = null): Collection|LengthAwarePaginator
    {
        return $this->productRepo->getAll($filter, $perPage);
    }

    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $product = $this->productRepo->create($data);

            $this->syncComboItems($product, $data);
            $this->syncProductVariants($product, $data['variants'] ?? []);

            return $product;
        });
    }

    public function updateProduct(string $uuid, array $data): Product
    {
        return DB::transaction(function () use ($uuid, $data) {
            $product = $this->productRepo->updateProduct($uuid, $data);

            if (! $product) {
                throw new \Exception('Product not found');
            }

            $product = $this->productRepo->findByUuid($uuid);

            $this->syncComboItems($product, $data);
            $this->syncProductVariants($product, $data['variants'] ?? []);

            return $product;
        });
    }

    public function findByUuid(string $uuid): Product
    {
        return $this->productRepo->findByUuid($uuid);
    }

    public function findBySlug(string $slug): Product
    {
        return $this->productRepo->findBySlug($slug);
    }

    public function getRelatedProducts(Product $product, int $limit = 4)
    {
        return $this->productRepo->getAll([], $limit);
    }

    public function getProductReviews(Product $product)
    {
        return [];
    }

    public function mergeImages(array $oldImages, array $newImages): array
    {
        $images = [];

        foreach (array_merge($oldImages, $newImages) as $image) {
            if (empty($image)) {
                continue;
            }

            if (is_array($image)) {
                $images = array_merge($images, $image);
                continue;
            }

            if (is_string($image)) {
                $images = array_merge($images, $this->extractImagePathsFromString($image));
            }
        }

        return array_values(array_unique($images));
    }

    public function storeUploadedImages(array $images): array
    {
        return array_map(
            fn (UploadedFile $image) => $image->store(self::FOLDER_UPLOAD_IMAGE, 'public'),
            $images
        );
    }

    public function storeUploadedImage(UploadedFile $image): string
    {
        return $image->store(self::FOLDER_UPLOAD_IMAGE, 'public');
    }

    public function buildImagePayload(array $oldImages, array $newImages): array
    {
        return $this->mergeImages($oldImages, $newImages);
    }

    public function syncMediaCollection(Product $product, array $files): void
    {
        $product->clearMediaCollection('product-images');

        foreach ($files as $file) {
            $product->addMedia($file)
                ->preservingOriginal()
                ->toMediaCollection('product-images');
        }
    }

    public function getProducts(array $filters = []): Collection
    {
        $products = $this->productRepo->getProducts($filters);

        return $products;
    }

    public function getProductVariants(int $productId)
    {
        return ProductVariants::where('product_id', $productId)
            ->with('attributeValues.attribute')
            ->get();
    }

    public function getProductAttributes(int $productId)
    {
        return Attribute::whereHas('products', function ($query) use ($productId) {
            $query->where('product_id', $productId);
        })->with('attributeValues')->get();
    }

    public function render(Collection|LengthAwarePaginator $products): array
    {
        $items = $products instanceof LengthAwarePaginator
            ? $products->getCollection()
            : $products;

        $items->each(function ($product) {
            $product->edit_url = route('admin.products.edit', $product->uuid);
            $product->delete_url = route('admin.products.destroy', $product->uuid);
            $product->image = $product->image ? '<img class="rounded border" src="'.$product->get_image_url().'" alt="'.e($product->title).'" width="80" height="80" />' : '';
            $product->category = $product->category ? $product->category->name : '';
            $product->status_label = $product->status->getBadge();
        });

        return [
            'products' => $products,
            'columns' => $this->renderColumnsTable(),
        ];
    }

    private function renderColumnsTable(): array
    {
        $columns = [
            [
                'label' => __('admin.products.index.image'),
                'field' => 'image',
                'render' => true,
            ],
            [
                'label' => __('admin.products.index.title'),
                'field' => 'title',
            ],
            [
                'label' => __('admin.products.index.category'),
                'field' => 'category',
            ],
            [
                'label' => __('admin.products.index.status'),
                'field' => 'status_label',
                'render' => true,
            ],
        ];

        return $columns;
    }

    public function deleteProduct(string $uuid): bool
    {
        $product = $this->productRepo->findByUuid($uuid);

        if (! $product) {
            throw new \Exception('Product not found');
        }

        $product->clearMediaCollection('product-images');

        return $this->productRepo->delete($product->id);
    }

    private function syncProductVariants(Product $product, array $data): void
    {
        $data = $this->normalizeVariantPayload($data);
        $arrayProductAttributeValues = $this->createDataProductAttributeValues($product, $data);
        $product->productAttributeValues()->delete();
        if (! empty($arrayProductAttributeValues)) {
            $product->productAttributeValues()->createMany($arrayProductAttributeValues);
        }

        $variantIdsToKeep = [];
        foreach ($this->createDataProductVariants($product, $data['rows'] ?? []) as $productVariant) {
            $productVariantValueIds = $this->extractVariantValueIds($productVariant);
            $variantId = isset($productVariant['variant_id']) ? (int) $productVariant['variant_id'] : null;
            unset($productVariant['variant_id'], $productVariant['combination_key']);

            $variant = $variantId
                ? $product->productVariants()->find($variantId)
                : null;

            if ($variant) {
                $variant->update($productVariant);
            } else {
                $variant = $product->productVariants()->create($productVariant);
            }

            $variant->attributeValues()->sync($productVariantValueIds);
            $variantIdsToKeep[] = $variant->id;
        }

        if (empty($variantIdsToKeep)) {
            $product->productVariants()->delete();
        } else {
            $product->productVariants()->whereNotIn('id', $variantIdsToKeep)->delete();
        }
    }

    private function normalizeVariantPayload(array $data): array
    {
        $attributes = collect($data['attributes'] ?? [])
            ->map(function ($attributeRow) {
                return [
                    'id' => (int) ($attributeRow['id'] ?? 0),
                    'value' => $this->normalizeVariantValueIds($attributeRow['value'] ?? []),
                ];
            })
            ->filter(fn ($attributeRow) => $attributeRow['id'] > 0 && ! empty($attributeRow['value']))
            ->unique('id')
            ->values()
            ->all();

        $rows = collect($data['rows'] ?? [])
            ->map(function ($productVariant) {
                $valueIds = $this->normalizeVariantValueIds(
                    $productVariant['attribute_value_ids'] ?? $productVariant['combination_key'] ?? []
                );

                return [
                    'variant_id' => isset($productVariant['variant_id']) && $productVariant['variant_id'] !== ''
                        ? (int) $productVariant['variant_id']
                        : null,
                    'attribute_value_ids' => implode(',', $valueIds),
                    'combination_key' => implode(',', $valueIds),
                    'price' => $productVariant['price'] ?? null,
                    'sale_price' => $productVariant['sale_price'] ?? null,
                    'stock' => $productVariant['stock'] ?? null,
                    'sku' => $productVariant['sku'] ?? null,
                    'barcode' => $productVariant['barcode'] ?? null,
                    'image' => $productVariant['image'] ?? null,
                ];
            })
            ->filter(fn ($productVariant) => ! empty($productVariant['attribute_value_ids']))
            ->unique('combination_key')
            ->values()
            ->all();

        return [
            'attributes' => $attributes,
            'rows' => $rows,
        ];
    }

    private function createDataProductAttributeValues(Product $product, array $data): array
    {
        if (! isset($data['attributes'])) {
            return [];
        }

        $productAttributeValues = [];
        foreach ($data['attributes'] as $attributeRow) {
            $attributeId = $attributeRow['id'] ?? null;
            if (! $attributeId || empty($attributeRow['value'])) {
                continue;
            }

            foreach ($attributeRow['value'] as $attributeValueId) {
                if (! $attributeValueId) {
                    continue;
                }

                    $productAttributeValues[] = [
                        'product_id' => $product->id,
                        'attribute_id' => $attributeId,
                        'attribute_value_id' => $attributeValueId,
                    ];
            }
        }

        return $productAttributeValues;
    }

    private function createDataProductVariants(Product $product, array $data): array
    {
        if (empty($data)) {
            return [];
        }

        $productVariants = [];
        foreach ($data as $key => $productVariant) {
            $productVariants[$key] = [
                'product_id' => $product->id,
                'variant_id' => $productVariant['variant_id'] ?? '',
                'price' => $productVariant['price'] ?? '',
                'sale_price' => $productVariant['sale_price'] ?? '',
                'stock' => $productVariant['stock'] ?? '',
                'sku' => $productVariant['sku'] ?? '',
                'barcode' => $productVariant['barcode'] ?? '',
                'image' => $productVariant['image'] ?? '',
                'combination_key' => $productVariant['combination_key'] ?? '',
            ];

            if (isset($productVariant['attribute_value_ids'])) {
                $productVariants[$key]['attribute_value_ids'] = $productVariant['attribute_value_ids'];
            }
        }

        return $productVariants;
    }

    private function extractVariantValueIds(array &$productVariant): array
    {
        if (empty($productVariant['attribute_value_ids'])) {
            return [];
        }

        $valueIds = $this->normalizeVariantValueIds($productVariant['attribute_value_ids']);
        unset($productVariant['attribute_value_ids']);

        return $valueIds;
    }

    private function syncComboItems(Product $product, array $data): void
    {
        if (($data['types'] ?? null) === ProductTypes::COMBO->value) {
            $product->comboItems()->sync($data['products'] ?? []);

            return;
        }

        $product->comboItems()->detach();
    }

    private function extractImagePathsFromString(string $value): array
    {
        $candidate = trim($value);

        for ($i = 0; $i < 5; $i++) {
            $decoded = json_decode(stripslashes($candidate), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                break;
            }

            if (is_array($decoded)) {
                return $this->mergeImages($decoded, []);
            }

            if (! is_string($decoded)) {
                break;
            }

            $candidate = trim($decoded);
        }

        preg_match_all('/https?:\/\/[^\s"\']+|product\/[A-Za-z0-9_\-\.\/]+/', stripslashes($candidate), $matches);
        if (! empty($matches[0])) {
            return array_values(array_unique(array_map(
                fn (string $path) => trim($path, "\"'"),
                $matches[0]
            )));
        }

        return [trim($candidate, "\"'")];
    }

    private function normalizeVariantValueIds(array|string|null $value): array
    {
        $valueIds = is_array($value)
            ? $value
            : explode(',', (string) $value);

        return collect($valueIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
