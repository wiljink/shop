<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderStatusHistory>
 */
class OrderStatusHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'from_status' => OrderStatus::Pending,
            'to_status' => OrderStatus::Paid,
            'changed_by' => User::factory(),
        ];
    }

    /**
     * Indicate that this row records the order's creation.
     */
    public function initial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'from_status' => null,
            'to_status' => OrderStatus::Pending,
        ]);
    }

    /**
     * Indicate that the system, not a user, made the change.
     */
    public function bySystem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'changed_by' => null,
        ]);
    }
}
