<?php

namespace Database\Factories;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => OrderStatus::PENDING->value,
            'total_amount' => fake()->randomFloat(2, 20, 2000),
            'currency' => 'USD',
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => OrderStatus::COMPLETED->value]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => OrderStatus::CANCELLED->value]);
    }
}
