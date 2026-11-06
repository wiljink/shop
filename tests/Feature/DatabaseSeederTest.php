<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_catalog_and_customers(): void
    {
        $this->seed();

        $this->assertSame(5, Category::count());
        $this->assertSame(50, Product::count());
        $this->assertSame(4, User::count());
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }

    public function test_each_customer_has_two_to_four_orders_with_one_to_five_items(): void
    {
        $this->seed();

        $customers = User::where('email', '!=', 'test@example.com')->withCount('orders')->get();

        $this->assertCount(3, $customers);

        foreach ($customers as $customer) {
            $this->assertGreaterThanOrEqual(2, $customer->orders_count);
            $this->assertLessThanOrEqual(4, $customer->orders_count);
        }

        foreach (Order::withCount('items')->get() as $order) {
            $this->assertGreaterThanOrEqual(1, $order->items_count);
            $this->assertLessThanOrEqual(5, $order->items_count);
        }
    }

    public function test_each_order_total_equals_the_sum_of_its_items(): void
    {
        $this->seed();

        foreach (Order::with('items')->get() as $order) {
            $itemsTotalInCents = 0;

            foreach ($order->items as $item) {
                $lineTotalInCents = (int) round($item->line_total * 100);

                $this->assertSame((int) round($item->unit_price * 100) * $item->quantity, $lineTotalInCents);

                $itemsTotalInCents += $lineTotalInCents;
            }

            $this->assertSame($itemsTotalInCents, (int) round($order->total * 100));
            $this->assertSame($order->subtotal, $order->total);
        }
    }
}
