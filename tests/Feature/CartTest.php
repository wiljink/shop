<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_add_to_cart(): void
    {
        $product = Product::factory()->create();

        $this->post(route('cart.store', $product))->assertRedirect(route('login'));
    }

    public function test_adding_the_same_product_twice_increases_the_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs(User::factory()->create());

        $this->post(route('cart.store', $product));
        $this->post(route('cart.store', $product))
            ->assertSessionHas('cart', [$product->id => 2]);
    }

    public function test_quantity_cannot_exceed_stock(): void
    {
        $product = Product::factory()->create(['stock' => 1]);

        $this->actingAs(User::factory()->create());

        $this->post(route('cart.store', $product));
        $this->post(route('cart.store', $product))
            ->assertSessionHas('cart', [$product->id => 1])
            ->assertSessionHas('cart-error');
    }

    public function test_out_of_stock_product_cannot_be_added_to_cart(): void
    {
        $product = Product::factory()->create(['stock' => 0]);

        $this->actingAs(User::factory()->create())
            ->post(route('cart.store', $product))
            ->assertSessionMissing('cart')
            ->assertSessionHas('cart-error');
    }

    public function test_cart_page_lists_lines_and_total(): void
    {
        $product = Product::factory()->create(['name' => 'Kettle', 'price' => 10, 'stock' => 5]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$product->id => 2]])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Kettle')
            ->assertSee('₱20.00');
    }

    public function test_quantity_can_be_updated(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$product->id => 1]])
            ->patch(route('cart.update', $product), ['quantity' => 4])
            ->assertSessionHas('cart', [$product->id => 4]);
    }

    public function test_quantity_cannot_be_updated_beyond_stock_or_below_one(): void
    {
        $product = Product::factory()->create(['stock' => 3]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$product->id => 1]])
            ->patch(route('cart.update', $product), ['quantity' => 4])
            ->assertSessionHasErrors('quantity');

        $this->patch(route('cart.update', $product), ['quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->assertSame([$product->id => 1], session('cart'));
    }

    public function test_product_can_be_removed_from_the_cart(): void
    {
        $kept = Product::factory()->create();
        $removed = Product::factory()->create();

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$kept->id => 1, $removed->id => 2]])
            ->delete(route('cart.destroy', $removed))
            ->assertSessionHas('cart', [$kept->id => 1]);
    }
}
