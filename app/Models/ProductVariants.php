<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariants extends Model
{
    use HasFactory;

    protected $table = 'product_variants';

    protected $appends = [
        'name',
    ];

    protected $fillable = [
        'product_id',
        'price',
        'sale_price',
        'stock',
        'sku',
        'barcode',
        'image',
    ];

    /**
     * Get the product that owns this variant
     *
     * @return BelongsTo<Product, ProductVariants>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Get the attribute values for this variant
     *
     * @return BelongsToMany<AttributeValue, ProductVariants>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_variant_values', 'product_variant_id', 'attribute_value_id')->distinct();
    }

    /**
     * Get the variant values for this variant
     *
     * @return HasMany<ProductVariantValues, ProductVariants>
     */
    public function productVariantValues(): HasMany
    {
        return $this->hasMany(ProductVariantValues::class, 'product_variant_id');
    }

    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    public function getNameAttribute(): string
    {
        $attributeValues = $this->relationLoaded('attributeValues')
            ? $this->attributeValues
            : $this->attributeValues()->with('attribute')->get();

        return $attributeValues
            ->sortBy(fn (AttributeValue $attributeValue) => ($attributeValue->attribute?->name ?? '').'|'.$attributeValue->name)
            ->pluck('name')
            ->implode(' / ');
    }
}
