<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductsTableFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_it_filters_products_by_category(): void
    {
        $shoes = Category::factory()->create();
        $hats = Category::factory()->create();
        $shoeProducts = Product::factory()->count(2)->create(['category_id' => $shoes->id]);
        $hatProduct = Product::factory()->create(['category_id' => $hats->id]);

        Livewire::test(ListProducts::class)
            ->filterTable('category', $shoes->id)
            ->assertCanSeeTableRecords($shoeProducts)
            ->assertCanNotSeeTableRecords([$hatProduct]);
    }

    public function test_it_filters_products_by_created_and_updated_date_range(): void
    {
        $old = Product::factory()->create(['created_at' => '2026-01-10', 'updated_at' => '2026-01-12']);
        $recent = Product::factory()->create(['created_at' => '2026-03-10', 'updated_at' => '2026-03-12']);

        Livewire::test(ListProducts::class)
            ->filterTable('created_at', ['created_at_from' => '2026-03-01', 'created_at_until' => '2026-03-31'])
            ->assertCanSeeTableRecords([$recent])
            ->assertCanNotSeeTableRecords([$old]);

        Livewire::test(ListProducts::class)
            ->filterTable('updated_at', ['updated_at_from' => '2026-01-01', 'updated_at_until' => '2026-01-31'])
            ->assertCanSeeTableRecords([$old])
            ->assertCanNotSeeTableRecords([$recent]);
    }

    public function test_updated_at_is_blank_when_it_matches_the_created_date(): void
    {
        $untouched = Product::factory()->create(['created_at' => '2026-03-10 08:00:00', 'updated_at' => '2026-03-10 17:00:00']);
        $edited = Product::factory()->create(['created_at' => '2026-03-10', 'updated_at' => '2026-03-15']);

        Livewire::test(ListProducts::class)
            ->assertTableColumnStateSet('updated_at', null, $untouched)
            ->assertTableColumnStateNotSet('updated_at', null, $edited);
    }

    public function test_it_filters_products_by_stock_status(): void
    {
        $inStock = Product::factory()->create(['stock' => 50]);
        $lowStock = Product::factory()->create(['stock' => 3]);
        $outOfStock = Product::factory()->create(['stock' => 0]);

        Livewire::test(ListProducts::class)
            ->filterTable('stock_status', 'out_of_stock')
            ->assertCanSeeTableRecords([$outOfStock])
            ->assertCanNotSeeTableRecords([$inStock, $lowStock]);

        Livewire::test(ListProducts::class)
            ->filterTable('stock_status', 'low_stock')
            ->assertCanSeeTableRecords([$lowStock])
            ->assertCanNotSeeTableRecords([$inStock, $outOfStock]);

        Livewire::test(ListProducts::class)
            ->filterTable('stock_status', 'in_stock')
            ->assertCanSeeTableRecords([$inStock, $lowStock])
            ->assertCanNotSeeTableRecords([$outOfStock]);
    }
}
