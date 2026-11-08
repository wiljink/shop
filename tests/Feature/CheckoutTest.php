<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('checkout.show'))->assertRedirect(route('login'));
        $this->post(route('checkout.store'))->assertRedirect(route('login'));
    }

    public function test_cart_shows_a_proceed_to_checkout_link(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$product->id => 1]])
            ->get(route('cart.index'))
            ->assertSee('Proceed to checkout')
            ->assertSee(route('checkout.show'), false);
    }

    public function test_empty_cart_redirects_back_to_the_cart(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('checkout.show'))->assertRedirect(route('cart.index'));
        $this->post(route('checkout.store'))->assertRedirect(route('cart.index'));
    }

    public function test_checkout_page_summarises_the_cart(): void
    {
        $product = Product::factory()->create(['price' => '100.50', 'stock' => 5]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$product->id => 2]])
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('₱201.00')
            ->assertSee('Place order');
    }

    public function test_employees_cannot_place_orders(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs(User::factory()->employee()->create())
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('checkout.store'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart-error');

        $this->assertSame(0, Order::count());
    }

    public function test_placing_an_order_creates_it_decrements_stock_and_clears_the_cart(): void
    {
        $user = User::factory()->create();
        $a = Product::factory()->create(['price' => '100.50', 'stock' => 5]);
        $b = Product::factory()->create(['price' => '19.99', 'stock' => 3]);

        config(['services.paymongo.secret_key' => 'sk_test_fake']);
        Http::fake([
            'api.paymongo.com/*' => Http::response([
                'data' => ['id' => 'cs_123', 'attributes' => ['checkout_url' => 'https://pm.link/cs_123']],
            ]),
        ]);

        $response = $this->actingAs($user)
            ->withSession(['cart' => [$a->id => 2, $b->id => 1]])
            ->post(route('checkout.store'), ['notes' => 'Leave at the gate']);

        $order = Order::firstOrFail();
        $response->assertRedirect('https://pm.link/cs_123');
        $this->assertSame('cs_123', $order->payment_session_id);

        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('Leave at the gate', $order->notes);
        $this->assertSame('220.99', $order->total);
        $this->assertNotNull($order->placed_at);
        $this->assertCount(2, $order->items);
        $this->assertSame('201.00', $order->items->firstWhere('product_id', $a->id)->line_total);
        $this->assertSame(3, $a->fresh()->stock);
        $this->assertSame(2, $b->fresh()->stock);
        $this->assertNull(session('cart'));
    }

    public function test_it_refuses_to_oversell_and_creates_no_order(): void
    {
        $product = Product::factory()->create(['stock' => 1]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$product->id => 3]])
            ->post(route('checkout.store'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart-error');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame([$product->id => 3], session('cart'));
    }

    public function test_notes_are_length_limited(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [$product->id => 1]])
            ->post(route('checkout.store'), ['notes' => str_repeat('a', 501)])
            ->assertSessionHasErrors('notes');

        $this->assertSame(0, Order::count());
    }

    public function test_customers_can_view_only_their_own_order(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($order->user)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->number);

        $this->actingAs(User::factory()->create())->get(route('orders.show', $order))
            ->assertForbidden();
    }
}
