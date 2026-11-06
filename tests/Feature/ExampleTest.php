<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_visiting_the_home_page_are_sent_to_the_login_page(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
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
