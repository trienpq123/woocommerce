<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProductVariants>
 */
class ProductVariantsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::all()->random()->id,
            'price' => fake()->randomFloat(2, 10, 1000),
            'sale_price' => fake()->randomFloat(2, 10, 1000),
            'stock' => fake()->numberBetween(0, 100),
            'sku' => fake()->unique()->uuid(),
            'barcode' => fake()->ean13(),
            'image' => 'https://placehold.co/600x400/e2e8f0/1e293b?text=Product+Variant',
        ];
    }
}
