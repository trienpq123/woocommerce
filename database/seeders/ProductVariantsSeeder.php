<?php

namespace Database\Seeders;

use App\Enums\ProductStockStatus;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductAttributeValues;
use App\Models\ProductVariants;
use App\Models\ProductVariantValues;
use Illuminate\Database\Seeder;

class ProductVariantsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $product = Product::query()->orderBy('id')->first();

        if (! $product) {
            $this->command->warn('No product found. Skipping variant showcase seeding.');

            return;
        }

        $colorAttribute = Attribute::query()->where('slug', 'color')->first();
        $storageAttribute = Attribute::query()->where('slug', 'storage')->first();

        if (! $colorAttribute || ! $storageAttribute) {
            $this->command->warn('Required attributes not found. Skipping variant showcase seeding.');

            return;
        }

        $red = AttributeValue::query()->where('attribute_id', $colorAttribute->id)->where('slug', 'red')->first();
        $blue = AttributeValue::query()->where('attribute_id', $colorAttribute->id)->where('slug', 'blue')->first();
        $storage64 = AttributeValue::query()->where('attribute_id', $storageAttribute->id)->where('slug', '64gb')->first();
        $storage128 = AttributeValue::query()->where('attribute_id', $storageAttribute->id)->where('slug', '128gb')->first();

        if (! $red || ! $blue || ! $storage64 || ! $storage128) {
            $this->command->warn('Required attribute values not found. Skipping variant showcase seeding.');

            return;
        }

        $product->update([
            'title' => 'Hai san combo bien the demo',
            'slug' => 'hai-san-combo-bien-the-demo',
            'stock_quantity' => 0,
        ]);

        $product->productVariants()->delete();
        ProductAttributeValues::query()->where('product_id', $product->id)->delete();

        foreach ([$red, $blue] as $colorValue) {
            ProductAttributeValues::firstOrCreate([
                'product_id' => $product->id,
                'attribute_id' => $colorAttribute->id,
                'attribute_value_id' => $colorValue->id,
            ]);
        }

        foreach ([$storage64, $storage128] as $storageValue) {
            ProductAttributeValues::firstOrCreate([
                'product_id' => $product->id,
                'attribute_id' => $storageAttribute->id,
                'attribute_value_id' => $storageValue->id,
            ]);
        }

        $variantDefinitions = [
            [
                'price' => 199000,
                'sale_price' => 179000,
                'stock' => 5,
                'sku' => 'DEMO-RED-64',
                'image' => 'https://placehold.co/600x400/fca5a5/7f1d1d?text=Variant+Do+64GB',
                'values' => [$red, $storage64],
            ],
            [
                'price' => 229000,
                'sale_price' => 0,
                'stock' => 0,
                'sku' => 'DEMO-BLUE-128',
                'image' => 'https://placehold.co/600x400/93c5fd/1e3a8a?text=Variant+Xanh+128GB',
                'values' => [$blue, $storage128],
            ],
        ];

        foreach ($variantDefinitions as $definition) {
            $variant = ProductVariants::create([
                'product_id' => $product->id,
                'price' => $definition['price'],
                'sale_price' => $definition['sale_price'],
                'stock' => $definition['stock'],
                'sku' => $definition['sku'],
                'image' => $definition['image'],
            ]);

            foreach ($definition['values'] as $attributeValue) {
                ProductVariantValues::create([
                    'product_variant_id' => $variant->id,
                    'attribute_value_id' => $attributeValue->id,
                ]);
            }
        }

        $simpleProduct = Product::query()
            ->where('id', '!=', $product->id)
            ->orderBy('id')
            ->first();

        if ($simpleProduct) {
            $simpleProduct->update([
                'title' => 'Hai san don le demo',
                'slug' => 'hai-san-don-le-demo',
                'stock_quantity' => 12,
                'stock_status' => ProductStockStatus::IN_STOCK->value,
            ]);
        }
    }
}
