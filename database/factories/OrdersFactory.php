<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Orders>
 */
class OrdersFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => $this->faker->unique()->uuid(),
            'user_id' => null,
            'name' => $this->faker->name(),
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->unique()->safeEmail(),
            'address' => $this->faker->streetAddress(),
            'province' => $this->faker->city(),
            'district' => $this->faker->city(),
            'ward' => $this->faker->city(),
            'status' => $this->faker->randomElement(OrderStatus::cases())->value,
            'sub_total' => $this->faker->randomFloat(2, 100000, 5000000),
            'total' => $this->faker->randomFloat(2, 100000, 5000000),
            'coupon_code' => $this->faker->optional(0.3)->randomElement(['SALE10', 'SALE20', 'DISCOUNT30', 'WELCOME50']),
            'discount_amount' => $this->faker->randomFloat(2, 0, 500000),
            'shipping_fee' => $this->faker->randomFloat(2, 15000, 50000),
            'payment_method' => $this->faker->randomElement(PaymentMethod::cases())->value,
            'payment_status' => $this->faker->randomElement(PaymentStatus::cases())->value,
            'note' => $this->faker->optional(0.7)->sentence(10),
        ];
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => OrderStatus::PROCESS->value,
                'payment_status' => PaymentStatus::PROCESS->value,
            ];
        });
    }

    public function processing()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => OrderStatus::PROCESS->value,
                'payment_status' => PaymentStatus::CONFIRM->value,
            ];
        });
    }

    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => OrderStatus::DELIVERED->value,
                'payment_status' => PaymentStatus::COMPLETE->value,
            ];
        });
    }

    public function cancelled()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => OrderStatus::CANCEL->value,
                'payment_status' => PaymentStatus::CANCELLED->value,
            ];
        });
    }
}
