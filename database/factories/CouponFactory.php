<?php

namespace Database\Factories;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Mặc định là coupon "đang hoạt động, không giới hạn": các state quyết định
 * trạng thái tường minh, không dùng giá trị ngẫu nhiên cho các trường ảnh hưởng tính hợp lệ.
 *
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
            'type' => CouponType::PERCENT->value,

            'value' => 10,
            'min_order_amount' => 0,
            'max_discount' => null,
            'usage_limit' => null,
            'used_count' => 0,
            'per_user_limit' => 0, // 0 = không giới hạn (cột NOT NULL, mặc định DB là 1)
            'is_active' => CouponStatus::ACTIVE->value,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
            'description' => fake()->sentence(),
            'product_ids' => [],
            'category_ids' => [],
            'user_ids' => [],
            'user_role' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'is_active' => true,
            'starts_at' => now()->subWeek(),
            'expires_at' => now()->subDay(),
        ]);
    }

    public function notStarted(): static
    {
        return $this->state(fn () => [
            'is_active' => true,
            'starts_at' => now()->addDay(),
            'expires_at' => now()->addMonth(),
        ]);
    }

    public function exhausted(int $limit = 1): static
    {
        return $this->state(fn () => [
            'usage_limit' => $limit,
            'used_count' => $limit,
        ]);
    }

    public function percent(float $value, ?float $maxDiscount = null): static
    {
        return $this->state(fn () => [
            'type' => CouponType::PERCENT->value,
            'value' => $value,
            'max_discount' => $maxDiscount,
        ]);
    }

    public function fixed(float $value): static
    {
        return $this->state(fn () => [
            'type' => CouponType::FIXED->value,
            'value' => $value,
        ]);
    }

    public function freeShip(): static
    {
        return $this->state(fn () => [
            'type' => CouponType::FREE_SHIP->value,
            'value' => 0,
        ]);
    }

    public function startsSoon(): static
    {
        return $this->notStarted();
    }

    public function expiresSoon(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->addHour(),
        ]);
    }
}
