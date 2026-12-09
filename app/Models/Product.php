<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ProductStockStatus;
use App\Enums\ProductTypes;
use App\Presenter\ProductPresenter;
use App\Support\Casts\SanitizedHtml;
use App\Traits\HasFilters;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Product extends Model implements HasMedia
{
    use HasFactory, HasFilters, InteractsWithMedia, Searchable;

    protected $table = 'products';

    protected $fillable = [
        'title',
        'uuid',
        'slug',
        'sale_price',
        'price',
        'stock_quantity',
        'status',
        'stock_status',
        'description',
        'image',
        'category_id',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'types',
    ];

    protected $casts = [
        'image' => 'json',
        'status' => ProductStatus::class,
        'types' => ProductTypes::class,
        'stock_status' => ProductStockStatus::class,
        'description' => SanitizedHtml::class,
    ];

    protected function getImageAttribute($value)
    {
        if (empty($value)) {
            return [];
        }

        return $this->normalizeImagePaths($value);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'product_attribute_values', 'product_id', 'attribute_id')->distinct();
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_attribute_values', 'product_id', 'attribute_value_id')->distinct();
    }

    public function productAttributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValues::class, 'product_id');
    }

    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariants::class, 'product_id');
    }

    public function comboItems(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'combo_item', 'product_id', 'combo_id');
    }

    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(\App\Models\Review::class)->where('is_approved', true);
    }

    public function getAverageRatingAttribute(): float
    {
        return round($this->reviews()->avg('rating') ?? 0, 1);
    }

    public function presenter(): ProductPresenter
    {
        return new ProductPresenter($this);
    }

    /**
     * Scout: index name
     */
    public function searchableAs(): string
    {
        return 'products';
    }

    /**
     * Scout: fields to index
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => strip_tags($this->description ?? ''),
            'price' => (float) $this->price,
            'sale_price' => (float) ($this->sale_price ?? 0),
            'status' => $this->status?->value,
            'category_id' => $this->category_id,
            'types' => $this->types?->value,
        ];
    }

    /**
     * Scout: only index published products
     */
    public function shouldBeSearchable(): bool
    {
        return $this->status === ProductStatus::PUBLISHED;
    }

    /**
     * Spatie Media Library: define collections
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('product-images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
            ->registerMediaConversions(function () {
                $this->addMediaConversion('thumb')
                    ->width(300)
                    ->height(300)
                    ->nonQueued();

                $this->addMediaConversion('medium')
                    ->width(600)
                    ->height(600)
                    ->nonQueued();
            });
    }

    /**
     * Get first image URL — prefers Media Library, falls back to JSON image field
     */
    public function get_image_url(): string
    {
        $image = $this->getArrayLinkImage()[0] ?? '';

        return $this->resolveImageUrl($image);
    }

    public function getArrayLinkImage(): array
    {
        return $this->normalizeImagePaths($this->image);
    }

    public function resolveImageUrl(?string $image): string
    {
        if (empty($image)) {
            return '';
        }

        if (filter_var($image, FILTER_VALIDATE_URL)) {
            return $image;
        }

        return asset('storage/'.$image);
    }

    public function get_name(): string
    {
        return $this->title;
    }

    public function get_price(): string
    {
        return number_format($this->price, 0, '.', ',').'₫';
    }

    public function get_regular_price(): ?string
    {
        if ($this->sale_price) {
            return number_format($this->sale_price, 0, '.', ',').'₫';
        }

        return null;
    }

    public function get_discount_percent(): ?string
    {
        if ($this->sale_price) {
            return number_format((($this->price - $this->sale_price) / $this->price) * 100, 0, '.', ',').'%';
        }

        return null;
    }

    public function isOutOfStock(): bool
    {
        if ($this->productVariants()->exists()) {
            return ! $this->productVariants()->where('stock', '>', 0)->exists();
        }

        if (($this->stock_quantity ?? 0) > 0) {
            return (int) $this->stock_quantity <= 0;
        }

        return $this->stock_status === ProductStockStatus::OUT_OF_STOCK;
    }

    public function isPublished(): bool
    {
        return $this->status->value === ProductStatus::PUBLISHED->value;
    }

    private function normalizeImagePaths(string|array|null $value): array
    {
        if (empty($value)) {
            return [];
        }

        if (is_string($value)) {
            return $this->extractImagePathsFromString($value);
        }

        $paths = [];
        foreach ((array) $value as $item) {
            if (empty($item)) {
                continue;
            }

            if (is_array($item)) {
                $paths = array_merge($paths, $this->normalizeImagePaths($item));

                continue;
            }

            if (is_string($item)) {
                $paths = array_merge($paths, $this->extractImagePathsFromString($item));
            }
        }

        return array_values(array_unique($paths));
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
                return $this->normalizeImagePaths($decoded);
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
}
