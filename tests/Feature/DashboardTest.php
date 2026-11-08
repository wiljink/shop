<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $user = User::factory()->create();
        $team = $user->currentTeam;

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $team = $user->currentTeam;

        $response = $this
            ->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();
    }

    public function test_dashboard_shows_todays_sales_and_compares_products(): void
    {
        $kettle = Product::factory()->create(['name' => 'Kettle']);

        $this->saleOf($kettle, 100, now(), 2);
        $this->saleOf($kettle, 50, now()->subDays(8), 1);
        $this->saleOf($kettle, 999, now(), 1, cancelled: true);

        // Created last: each new user resets the default team in generated URLs.
        $user = User::factory()->create();
        $user->currentTeam;

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Sales today', '₱100.00', 'Orders today', '1', 'Units sold today', '2'])
            ->assertSee('Kettle')
            ->assertSee('▲ +100%')
            ->assertDontSee('999.00');
    }

    public function test_guests_visiting_the_plain_dashboard_url_are_sent_to_the_login_page(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_users_visiting_the_plain_dashboard_url_are_sent_to_their_team_dashboard(): void
    {
        $user = User::factory()->create();
        $team = $user->currentTeam;

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('dashboard', ['current_team' => $team->slug]));
    }

    public function test_sidebar_links_to_products_cart_and_checkout(): void
    {
        $user = User::factory()->create();
        $user->currentTeam;

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertSee(route('products.index'), false)
            ->assertSee(route('cart.index'), false)
            ->assertSee(route('checkout.show'), false);
    }

    public function test_dashboard_handles_having_no_sales(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('₱0.00')
            ->assertSee('No sales in the last 14 days yet.');
    }

    private function saleOf(Product $product, float $total, DateTimeInterface $placedAt, int $quantity, bool $cancelled = false): void
    {
        $order = Order::factory()
            ->state(['status' => $cancelled ? OrderStatus::Cancelled : OrderStatus::Paid])
            ->create(['placed_at' => $placedAt, 'total' => $total, 'subtotal' => $total]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $total / $quantity,
            'quantity' => $quantity,
            'line_total' => $total,
        ]);
    }
}
