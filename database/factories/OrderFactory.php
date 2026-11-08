<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'number' => 'ORD-'.$this->faker->unique()->numerify('########'),
            'status' => OrderStatus::Pending,
            'subtotal' => 0,
            'total' => 0,
            'notes' => null,
            'placed_at' => $this->faker->dateTimeBetween('-60 days'),
        ];
    }

    /**
     * Indicate that the order has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Paid,
        ]);
    }

    /**
     * Indicate that the order has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Cancelled,
        ]);
    }

    /**
     * Give the order a believable status trail instead of one jump from creation to its final status.
     *
     * Rows are written directly, so no OrderStatusChanged event or notification fires.
     * The payment step is attributed to the system; every other move to $actor (a new employee by default).
     */
    public function withHistory(?User $actor = null): static
    {
        return $this->afterCreating(function (Order $order) use ($actor): void {
            $steps = self::pathTo($order->status);
            $actor ??= User::factory()->employee()->create();

            // Reuse the row the Order model wrote on creation so the trail has a single creation entry.
            $order->statusHistories()->oldest('id')->firstOrFail()->update([
                'to_status' => OrderStatus::Pending,
                'created_at' => $order->placed_at ?? $order->created_at,
            ]);

            $from = OrderStatus::Pending;
            $at = CarbonImmutable::instance($order->placed_at ?? $order->created_at);

            foreach ($steps as $to) {
                $at = min($at->addMinutes(fake()->numberBetween(5, 2880)), CarbonImmutable::now());

                $order->statusHistories()->create([
                    'from_status' => $from,
                    'to_status' => $to,
                    'changed_by' => $to === OrderStatus::Paid ? null : $actor->id,
                    'created_at' => $at,
                ]);

                $from = $to;
            }
        });
    }

    /**
     * The statuses an order passes through, after Pending, to reach the given status.
     *
     * @return list<OrderStatus>
     */
    private static function pathTo(OrderStatus $status): array
    {
        return match ($status) {
            OrderStatus::Pending => [],
            OrderStatus::Paid => [OrderStatus::Paid],
            OrderStatus::Shipped => [OrderStatus::Paid, OrderStatus::Shipped],
            OrderStatus::Delivered => [OrderStatus::Paid, OrderStatus::Shipped, OrderStatus::Delivered],
            OrderStatus::Cancelled => fake()->boolean()
                ? [OrderStatus::Cancelled]
                : [OrderStatus::Paid, OrderStatus::Cancelled],
        };
    }
}
