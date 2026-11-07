<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('products.index'))->assertRedirect(route('login'));
    }

    public function test_products_are_shown_as_cards_with_price_and_stock_status(): void
    {
        Product::factory()->create(['name' => 'Kettle', 'price' => 24, 'stock' => 3]);
        Product::factory()->create(['name' => 'Teapot', 'price' => 12.5, 'stock' => 0]);
        Product::factory()->create(['name' => 'Mug', 'price' => 5, 'stock' => 1200]);

        $this->actingAs(User::factory()->create())
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Kettle')
            ->assertSee('₱24.00')
            ->assertSee('Only 3 left')
            ->assertSee('Teapot')
            ->assertSee('Out of stock')
            ->assertSee('1,200 in stock');
    }

    public function test_neighbouring_products_use_different_sample_images(): void
    {
        $first = Product::factory()->create();
        $second = Product::factory()->create();

        $this->assertNotSame($first->sampleImageUrl(), $second->sampleImageUrl());

        $this->actingAs(User::factory()->create())
            ->get(route('products.index'))
            ->assertSee($first->sampleImageUrl(), false)
            ->assertSee($second->sampleImageUrl(), false);
    }

    public function test_empty_state_is_shown_without_products(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('No products yet.');
    }
}
