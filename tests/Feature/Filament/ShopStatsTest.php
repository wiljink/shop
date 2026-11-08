<?php

namespace Tests\Feature\Filament;

use App\Enums\OrderStatus;
use App\Livewire\ShopStats;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShopStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_it_shows_paid_revenue_in_pesos_ignoring_other_statuses(): void
    {
        Order::factory()->create(['status' => OrderStatus::Paid, 'total' => '1000.50']);
        Order::factory()->create(['status' => OrderStatus::Paid, 'total' => '250.00']);
        Order::factory()->create(['status' => OrderStatus::Pending, 'total' => '9999.00']);
        Order::factory()->create(['status' => OrderStatus::Cancelled, 'total' => '5000.00']);

        Livewire::test(ShopStats::class)
            ->assertSee('Paid revenue')
            ->assertSee('₱1,250.50')
            ->assertDontSee('9,999');
    }

    public function test_it_counts_orders_created_today_only(): void
    {
        Order::factory()->count(2)->create(['created_at' => now()]);
        Order::factory()->create(['created_at' => now()->subDays(3)]);

        $stats = $this->statValues();

        $this->assertSame(2, $stats['Orders today']);
    }

    public function test_it_counts_pending_orders(): void
    {
        Order::factory()->count(3)->create(['status' => OrderStatus::Pending]);
        Order::factory()->create(['status' => OrderStatus::Paid]);

        $this->assertSame(3, $this->statValues()['Pending orders']);
    }

    /**
     * @return array<string, mixed>
     */
    private function statValues(): array
    {
        $widget = new class extends ShopStats
        {
            /** @return array<string, mixed> */
            public function values(): array
            {
                return collect($this->getStats())
                    ->mapWithKeys(fn ($stat): array => [(string) $stat->getLabel() => $stat->getValue()])
                    ->all();
            }
        };

        return $widget->values();
    }
}
