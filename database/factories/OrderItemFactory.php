<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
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
            'product_id' => Product::factory(),
            'product_name' => fn (array $attributes): string => Product::query()->findOrFail((int) $attributes['product_id'])->name,
            'unit_price' => fn (array $attributes): string => number_format((float) Product::query()->findOrFail((int) $attributes['product_id'])->price, 2, '.', ''),
            'quantity' => $this->faker->numberBetween(1, 3),
            'line_total' => fn (array $attributes): string => number_format(
                (int) round($attributes['unit_price'] * 100) * $attributes['quantity'] / 100,
                2,
                '.',
                '',
            ),
        ];
    }
}
