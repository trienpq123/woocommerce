<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Enums\ProductStockStatus;
use App\Enums\ProductTypes;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'uuid' => fake()->uuid(),
            'slug' => fake()->unique()->slug(),
            'sale_price' => fake()->randomFloat(2, 10, 1000),
            'price' => fake()->randomFloat(2, 10, 1000),
            'stock_quantity' => fake()->numberBetween(5, 50),
            'stock_status' => ProductStockStatus::IN_STOCK,
            'status' => ProductStatus::PUBLISHED,
            'description' => fake()->text(),
            'image' => ['https://placehold.co/600x400/e2e8f0/1e293b?text=Product+Image'],
            'category_id' => Category::count() > 0 ? Category::all()->random()->id : null,
            'meta_title' => fake()->word(),
            'meta_description' => Str::limit(fake()->text(), 255),
            'meta_keywords' => fake()->word(),
            'types' => fake()->randomElement(ProductTypes::cases()),
        ];
    }
}
