<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_visiting_the_home_page_see_the_landing_page(): void
    {
        $inStock = Product::factory()->create(['name' => 'Landing Lamp', 'stock' => 5]);
        $soldOut = Product::factory()->create(['name' => 'Sold Out Sofa', 'stock' => 0]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Start shopping')
            ->assertSee($inStock->name)
            ->assertDontSee($soldOut->name);
    }

    public function test_the_landing_page_renders_without_products(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('New products are on the way');
    }

    public function test_shop_url_leads_guests_to_login_and_users_to_products(): void
    {
        $this->get('/shop')->assertRedirect('/products');

        $this->get('/products')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get('/products')
            ->assertOk();
    }

    public function test_logged_in_users_visiting_the_home_page_are_sent_to_the_products(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertRedirect(route('products.index'));
    }
}
