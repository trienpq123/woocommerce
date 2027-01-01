<?php

namespace Database\Factories;

use App\Enums\CategoryStatus;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'slug' => fake()->slug(),
            'description' => fake()->text(),
            'image' => fake()->image(),
            'meta_keywords' => fake()->word(),
            'meta_description' => fake()->text(),
            'meta_title' => fake()->word(),
            'parent_id' => fake()->numberBetween(1, 10),
            'status' => fake()->randomElement(CategoryStatus::cases()),
        ];
    }
}
