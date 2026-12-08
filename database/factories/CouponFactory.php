<?php

namespace Database\Factories;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->regexify('[A-Z0-9]{8}'),
            'type' => CouponType::random()->value,

            'value' => fake()->randomFloat(2, 0, 100),
            'min_order_amount' => fake()->randomFloat(2, 0, 1000),
            'max_discount' => fake()->randomFloat(2, 0, 1000),
            'usage_limit' => fake()->randomNumber(3),
            'used_count' => fake()->randomNumber(3),
            'per_user_limit' => fake()->randomNumber(2),
            'is_active' => CouponStatus::ACTIVE->value,
            'starts_at' => fake()->dateTimeThisYear(),
            'expires_at' => fake()->dateTimeThisYear(),
            'description' => fake()->sentence(),
            'product_ids' => [],
            'category_ids' => [],
            'user_ids' => [],
            'user_role' => null,
        ];
    }

    public function startsSoon()
    {
        return $this->state(function (array $attributes) {
            return [
                'starts_at' => fake()->dateTimeThisYear(),
            ];
        });
    }

    public function expiresSoon()
    {
        return $this->state(function (array $attributes) {
            return [
                'expires_at' => fake()->dateTimeThisYear(),
            ];
        });
    }
}
