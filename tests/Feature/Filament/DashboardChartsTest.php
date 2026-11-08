<?php

namespace Tests\Feature\Filament;

use App\Enums\OrderStatus;
use App\Filament\Widgets\OrdersByStatusChart;
use App\Filament\Widgets\RevenueChart;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_orders_by_status_chart_counts_each_status(): void
    {
        Order::factory()->count(2)->create(['status' => OrderStatus::Paid]);
        Order::factory()->create(['status' => OrderStatus::Cancelled]);

        $series = Livewire::test(OrdersByStatusChart::class)->get('options')['series'];

        $this->assertSame(
            [0, 2, 0, 0, 1],
            $series,
        );
    }

    public function test_revenue_chart_sums_recent_non_cancelled_orders(): void
    {
        Order::factory()->create(['status' => OrderStatus::Paid, 'total' => '100.50', 'placed_at' => now()]);
        Order::factory()->create(['status' => OrderStatus::Cancelled, 'total' => '999.00', 'placed_at' => now()]);
        Order::factory()->create(['status' => OrderStatus::Paid, 'total' => '500.00', 'placed_at' => now()->subDays(60)]);

        $data = Livewire::test(RevenueChart::class)->get('options')['series'][0]['data'];

        $this->assertCount(30, $data);
        $this->assertSame(100.5, array_sum($data));
    }
}
