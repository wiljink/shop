<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $order = Order::factory()->create();

        $this->get(route('orders.confirmation', $order))->assertRedirect(route('login'));
    }

    public function test_a_paid_order_shows_the_processing_message_and_a_dashboard_button(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Paid]);
        $team = $order->user->personalTeam();

        $this->actingAs($order->user)
            ->get(route('orders.confirmation', $order))
            ->assertOk()
            ->assertSee('Your order is now processing')
            ->assertSee('Payment: Paid')
            ->assertSee($order->number)
            ->assertSee('Back to dashboard')
            ->assertSee(route('dashboard', ['current_team' => $team->slug]), false);
    }

    public function test_a_pending_order_does_not_claim_the_payment_was_received(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);

        $this->actingAs($order->user)
            ->get(route('orders.confirmation', $order))
            ->assertOk()
            ->assertSee('We are confirming your payment')
            ->assertDontSee('Payment: Paid');
    }

    public function test_a_cancelled_order_goes_back_to_the_order_page(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Cancelled]);

        $this->actingAs($order->user)
            ->get(route('orders.confirmation', $order))
            ->assertRedirect(route('orders.show', $order));
    }

    public function test_only_the_owner_can_view_the_confirmation(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Paid]);

        $this->actingAs(User::factory()->create())
            ->get(route('orders.confirmation', $order))
            ->assertForbidden();
    }
}
