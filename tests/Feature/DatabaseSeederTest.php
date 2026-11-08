<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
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

    public function test_each_seeded_order_has_a_valid_status_trail_ending_at_its_status(): void
    {
        $this->seed();

        foreach (Order::with('statusHistories')->get() as $order) {
            $rows = $order->statusHistories->sortBy('id')->values();

            $this->assertNull($rows->first()->from_status);
            $this->assertSame(OrderStatus::Pending, $rows->first()->to_status);
            $this->assertSame($order->status, $rows->last()->to_status);

            foreach ($rows->slice(1) as $i => $row) {
                $this->assertTrue($row->from_status->canMoveTo($row->to_status));
                $this->assertSame($rows[$i - 1]->to_status, $row->from_status);
                $this->assertTrue($row->created_at->gte($rows[$i - 1]->created_at));
            }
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
