<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.show', $product))->assertRedirect(route('login'));
    }

    public function test_product_listing_links_to_the_detail_page(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('products.index'))
            ->assertSee(route('products.show', $product), false);
    }

    public function test_detail_page_shows_product_information(): void
    {
        $product = Product::factory()->create([
            'name' => 'Kettle',
            'description' => 'Boils water quickly.',
            'price' => 24,
            'stock' => 10,
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Kettle')
            ->assertSee('Boils water quickly.')
            ->assertSee('₱24.00')
            ->assertSee('10 in stock');

        $this->assertDoesNotMatchRegularExpression('/<button[^>]*\sdisabled[\s>]/', $response->getContent());
    }

    public function test_add_to_cart_is_disabled_when_out_of_stock(): void
    {
        $product = Product::factory()->create(['stock' => 0]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Out of stock');

        $this->assertMatchesRegularExpression('/<button[^>]*\sdisabled[\s>]/', $response->getContent());
    }
}
