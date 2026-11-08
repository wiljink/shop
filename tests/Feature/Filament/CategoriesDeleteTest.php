<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Categories\Pages\ViewCategory;
use App\Filament\Resources\Categories\RelationManagers\ProductsRelationManager;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoriesDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_it_filters_categories_by_whether_they_have_products(): void
    {
        $withProducts = Category::factory()->create();
        Product::factory()->create(['category_id' => $withProducts->id]);
        $empty = Category::factory()->create();

        Livewire::test(ListCategories::class)
            ->filterTable('has_products', true)
            ->assertCanSeeTableRecords([$withProducts])
            ->assertCanNotSeeTableRecords([$empty]);

        Livewire::test(ListCategories::class)
            ->filterTable('has_products', false)
            ->assertCanSeeTableRecords([$empty])
            ->assertCanNotSeeTableRecords([$withProducts]);
    }

    public function test_it_filters_categories_by_created_date_range(): void
    {
        $old = Category::factory()->create(['created_at' => '2026-01-10']);
        $recent = Category::factory()->create(['created_at' => '2026-03-10']);

        Livewire::test(ListCategories::class)
            ->filterTable('created_at', ['created_at_from' => '2026-03-01', 'created_at_until' => '2026-03-31'])
            ->assertCanSeeTableRecords([$recent])
            ->assertCanNotSeeTableRecords([$old]);
    }

    public function test_the_category_page_lists_only_its_own_products(): void
    {
        $category = Category::factory()->create();
        $other = Category::factory()->create();
        $own = Product::factory()->count(3)->create(['category_id' => $category->id]);
        $foreign = Product::factory()->create(['category_id' => $other->id]);

        Livewire::test(ProductsRelationManager::class, [
            'ownerRecord' => $category,
            'pageClass' => ViewCategory::class,
        ])
            ->assertCanSeeTableRecords($own)
            ->assertCanNotSeeTableRecords([$foreign]);
    }

    public function test_an_empty_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        Livewire::test(ListCategories::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($category));

        $this->assertModelMissing($category);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        Livewire::test(ListCategories::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($category));

        $this->assertModelExists($category);
    }
}
