<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Resources\Suppliers\Pages\EditSupplier;
use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Filament\Resources\Suppliers\Pages\ViewSupplier;
use App\Filament\Resources\Suppliers\RelationManagers\ProductsRelationManager;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SuppliersResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_supplier_has_many_products(): void
    {
        $supplier = Supplier::factory()->create();
        Product::factory()->count(2)->create(['supplier_id' => $supplier->id]);

        $this->assertCount(2, $supplier->products);
        $this->assertTrue($supplier->products->first()->supplier->is($supplier));
    }

    public function test_products_relation_manager_lists_only_the_suppliers_products(): void
    {
        $supplier = Supplier::factory()->create();
        $mine = Product::factory()->count(2)->create(['supplier_id' => $supplier->id]);
        $other = Product::factory()->create(['supplier_id' => Supplier::factory()]);

        Livewire::test(ProductsRelationManager::class, [
            'ownerRecord' => $supplier,
            'pageClass' => ViewSupplier::class,
        ])
            ->assertCanSeeTableRecords($mine)
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_list_shows_suppliers_with_product_counts(): void
    {
        $supplier = Supplier::factory()->create();
        Product::factory()->count(3)->create(['supplier_id' => $supplier->id]);

        Livewire::test(ListSuppliers::class)
            ->assertCanSeeTableRecords([$supplier])
            ->assertTableColumnStateSet('products_count', 3, $supplier);
    }

    public function test_it_filters_suppliers_by_whether_they_have_products(): void
    {
        $with = Supplier::factory()->create();
        Product::factory()->create(['supplier_id' => $with->id]);
        $without = Supplier::factory()->create();

        Livewire::test(ListSuppliers::class)
            ->filterTable('has_products', true)
            ->assertCanSeeTableRecords([$with])
            ->assertCanNotSeeTableRecords([$without]);
    }

    public function test_can_create_a_supplier(): void
    {
        Livewire::test(CreateSupplier::class)
            ->fillForm(['name' => 'Cebu Tech', 'email' => 'hello@cebutech.test', 'phone' => '+63 917 555 0100'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('suppliers', ['email' => 'hello@cebutech.test']);
    }

    public function test_create_validates_required_and_unique_fields(): void
    {
        $existing = Supplier::factory()->create();

        Livewire::test(CreateSupplier::class)
            ->fillForm(['name' => null, 'email' => $existing->email])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'email' => 'unique']);
    }

    public function test_can_edit_a_supplier(): void
    {
        $supplier = Supplier::factory()->create();

        Livewire::test(EditSupplier::class, ['record' => $supplier->getKey()])
            ->fillForm(['name' => 'Renamed Supplier'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Renamed Supplier', $supplier->fresh()->name);
    }

    public function test_view_page_loads(): void
    {
        $supplier = Supplier::factory()->create();

        Livewire::test(ViewSupplier::class, ['record' => $supplier->getKey()])
            ->assertSuccessful()
            ->assertSee($supplier->name);
    }

    public function test_deleting_a_supplier_keeps_its_products(): void
    {
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create(['supplier_id' => $supplier->id]);

        Livewire::test(ListSuppliers::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($supplier));

        $this->assertModelMissing($supplier);
        $this->assertNull($product->fresh()->supplier_id);
    }
}
