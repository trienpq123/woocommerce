<?php

namespace App\Presenter;

use App\Models\Product;

class ProductPresenter
{
    public function __construct(private Product $product) {}

    public function present(): array
    {
        return [
            'id' => $this->product->id,
            'title' => $this->product->title,
            'price' => $this->product->price,
            'sale_price' => $this->product->sale_price,
            'description' => $this->product->description,
            'category_id' => $this->product->category_id,
            'image' => $this->product->image,
            'status' => $this->product->status,
            'slug' => $this->product->slug,
            'meta_title' => $this->product->meta_title,
            'meta_description' => $this->product->meta_description,
            'meta_keywords' => $this->product->meta_keywords,
        ];
    }

    public function hasVariant(): bool
    {
        return ! empty($this->product->productVariants->toArray());
    }

    public function minPrice(): int
    {
        return $this->product?->productVariants->min('price') ?? 0;
    }

    public function maxPrice(): int
    {
        return $this->product?->productVariants->max('price') ?? 0;
    }

    public function hasDiscount(): bool
    {
        return $this->product->sale_price > 0;
    }

    public function discountPercent(): int
    {
        return $this->product->sale_price / $this->product->price * 100;
    }

    public function discountPrice(): int
    {
        return $this->product->sale_price;
    }

    public function price(): int
    {
        return $this->product->price;
    }

    public function hasPrice(): bool
    {
        return $this->product->price > 0;
    }

    public function productVariants(): array
    {
        $vMaps = [];
        $variants = $this->product->productVariants;

        if (empty($variants)) {
            return [];
        }

        foreach ($variants as $variant) {
            $vMaps[] = [
                'id' => $variant->id,
                'price' => $variant->price,
                'sale_price' => $variant->sale_price,
                'discount_percent' => $variant->sale_price / $variant->price * 100,
                'stock' => $variant->stock,
                'attributes' => $variant->attributeValues->pluck('id')->toArray(),
            ];
        }

        return $vMaps;
    }

    public function attributes(): array
    {
        $attributes = [];
        foreach ($this->product->attributes as $attr) {
            $attributes[$attr->id] = [
                'id' => $attr->id,
                'name' => $attr->name,
                'slug' => $attr->slug,
            ];
        }

        return $attributes;
    }

    public function attributeValues(): array
    {
        $attributeValue = [];
        if ($this->product->attributeValues) {
            foreach ($this->product->attributeValues as $attrValue) {
                $attributeValue[$attrValue->attribute_id][] = [
                    'id' => $attrValue->id ?? '',
                    'attribute_id' => $attrValue->attribute_id ?? '',
                    'name' => $attrValue->name ?? '',
                    'slug' => $attrValue->slug ?? '',
                ];
            }
        }

        return $attributeValue;
    }

    // get attribute and attribute value of product, attribute value must in attribute
    public function productAttributes(): array
    {
        $attributeValues = $this->attributeValues();
        $attributes = $this->attributes();

        if (! empty($attributes)) {
            foreach ($attributes as $key => $attr) {
                $attributes[$key]['attribute_values'] = $attributeValues[$attr['id']] ?? [];
            }
        }

        return $attributes;
    }

    // check if product is out of stock
    public function isOutOfStock(): bool
    {
        if ($this->hasVariant()) {
            \Log::info('Product variants stock:', $this->product->productVariants->pluck('stock')->toArray());

            return $this->product->productVariants->every(fn ($variant) => $variant->stock <= 0);
        }

        return $this->product->isOutOfStock();
    }
}
