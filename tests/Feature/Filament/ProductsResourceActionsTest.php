<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Products\Pages\EditProducts;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProducts;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductsResourceActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_view_page_shows_the_product(): void
    {
        $product = Product::factory()->create();

        Livewire::test(ViewProducts::class, ['record' => $product->getKey()])
            ->assertSuccessful()
            ->assertSee($product->name)
            ->assertSeeHtml($product->imageUrl());
    }

    public function test_edit_page_loads_and_saves_changes(): void
    {
        $product = Product::factory()->create();
        $category = Category::factory()->create();

        Livewire::test(EditProducts::class, ['record' => $product->getKey()])
            ->assertFormSet(['name' => $product->name])
            ->fillForm(['name' => 'Updated name', 'category_id' => $category->id, 'price' => 12.5, 'stock' => 7])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated name',
            'category_id' => $category->id,
            'stock' => 7,
        ]);
    }

    public function test_edit_validates_required_fields(): void
    {
        $product = Product::factory()->create();

        Livewire::test(EditProducts::class, ['record' => $product->getKey()])
            ->fillForm(['name' => '', 'stock' => -1])
            ->call('save')
            ->assertHasFormErrors(['name' => 'required', 'stock' => 'min']);
    }

    public function test_a_product_can_be_deleted(): void
    {
        $product = Product::factory()->create();

        Livewire::test(ListProducts::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($product));

        $this->assertModelMissing($product);
    }

    public function test_a_product_with_orders_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        OrderItem::factory()->create(['product_id' => $product->id]);

        Livewire::test(ListProducts::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($product));

        $this->assertModelExists($product);
    }
}
