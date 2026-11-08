<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PayMongoPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_SECRET = 'whsk_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paymongo.secret_key' => 'sk_test_fake',
            'services.paymongo.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
    }

    public function test_it_sends_centavo_line_items_and_the_order_reference_to_paymongo(): void
    {
        Http::fake([
            'api.paymongo.com/*' => Http::response([
                'data' => ['id' => 'cs_1', 'attributes' => ['checkout_url' => 'https://pm.link/cs_1']],
            ]),
        ]);

        $order = Order::factory()->create();
        $product = Product::factory()->create();
        OrderItem::factory()->for($order)->for($product)->create([
            'product_name' => 'Linen Shirt',
            'unit_price' => '100.50',
            'quantity' => 2,
            'line_total' => '201.00',
        ]);

        $this->actingAs($order->user)
            ->post(route('orders.pay', $order))
            ->assertRedirect('https://pm.link/cs_1');

        Http::assertSent(function (Request $request): bool {
            $attributes = $request['data']['attributes'];
            $item = $attributes['line_items'][0];

            return $request->url() === 'https://api.paymongo.com/v1/checkout_sessions'
                && str_starts_with($request->header('Authorization')[0], 'Basic ')
                && $item['amount'] === 10050
                && $item['currency'] === 'PHP'
                && $item['quantity'] === 2
                && str_starts_with($attributes['reference_number'], 'ORD-');
        });
    }

    public function test_a_gateway_failure_keeps_the_order_and_shows_an_error(): void
    {
        Http::fake(['api.paymongo.com/*' => Http::response(['errors' => []], 500)]);

        $order = Order::factory()->create(['status' => OrderStatus::Pending]);

        $this->actingAs($order->user)
            ->post(route('orders.pay', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('order-error');

        $this->assertNull($order->fresh()->payment_session_id);
    }

    public function test_only_the_owner_can_start_payment_and_only_for_pending_orders(): void
    {
        Http::fake();

        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        $this->actingAs(User::factory()->create())
            ->post(route('orders.pay', $order))
            ->assertForbidden();

        $paid = Order::factory()->create(['status' => OrderStatus::Paid]);
        $this->actingAs($paid->user)
            ->post(route('orders.pay', $paid))
            ->assertRedirect(route('orders.show', $paid));

        Http::assertNothingSent();
    }

    public function test_a_valid_paid_webhook_marks_the_order_paid(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending, 'payment_session_id' => 'cs_77']);

        $this->webhook($this->paidEvent('cs_77'))->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_a_paid_webhook_records_a_system_status_history_row(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending, 'payment_session_id' => 'cs_78']);

        $this->webhook($this->paidEvent('cs_78'))->assertOk();

        $rows = $order->statusHistories()->where('to_status', OrderStatus::Paid->value)->get();

        $this->assertCount(1, $rows);
        $this->assertSame(2, $order->statusHistories()->count());
        $this->assertSame(OrderStatus::Pending, $rows->first()->from_status);
        $this->assertNull($rows->first()->changed_by);
    }

    public function test_a_duplicate_paid_webhook_writes_no_second_history_row(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending, 'payment_session_id' => 'cs_79']);

        $this->webhook($this->paidEvent('cs_79'))->assertOk();
        $count = $order->statusHistories()->count();

        $this->webhook($this->paidEvent('cs_79'))->assertOk();

        $this->assertSame($count, $order->statusHistories()->count());
        $this->assertSame(1, $order->statusHistories()->where('to_status', OrderStatus::Paid->value)->count());
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_a_paid_webhook_for_a_cancelled_order_is_logged_and_leaves_it_cancelled(): void
    {
        Log::spy();
        $order = Order::factory()->create(['status' => OrderStatus::Cancelled, 'payment_session_id' => 'cs_90']);

        $this->webhook($this->paidEvent('cs_90'))->assertOk();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_a_paid_webhook_for_an_unknown_session_is_logged(): void
    {
        Log::spy();

        $this->webhook($this->paidEvent('cs_nope'))->assertOk();

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_the_webhook_is_idempotent_and_does_not_touch_other_statuses(): void
    {
        $shipped = Order::factory()->create(['status' => OrderStatus::Shipped, 'payment_session_id' => 'cs_88']);

        $this->webhook($this->paidEvent('cs_88'))->assertOk();

        $this->assertSame(OrderStatus::Shipped, $shipped->fresh()->status);
    }

    public function test_the_webhook_rejects_bad_or_missing_signatures(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending, 'payment_session_id' => 'cs_99']);
        $body = json_encode($this->paidEvent('cs_99'));

        $this->call('POST', route('webhooks.paymongo'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => 't=1,te=wrong,li=wrong',
        ], $body)->assertForbidden();

        $this->call('POST', route('webhooks.paymongo'), [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)
            ->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_the_webhook_ignores_other_event_types(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending, 'payment_session_id' => 'cs_55']);

        $event = $this->paidEvent('cs_55');
        $event['data']['attributes']['type'] = 'payment.failed';

        $this->webhook($event)->assertOk();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    /**
     * @return array<string, mixed>
     */
    private function paidEvent(string $sessionId): array
    {
        return [
            'data' => [
                'id' => 'evt_1',
                'type' => 'event',
                'attributes' => [
                    'type' => 'checkout_session.payment.paid',
                    'data' => ['id' => $sessionId, 'type' => 'checkout_session'],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function webhook(array $event): TestResponse
    {
        $body = json_encode($event);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, self::WEBHOOK_SECRET);

        return $this->call('POST', route('webhooks.paymongo'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => "t={$timestamp},te={$signature},li=",
        ], $body);
    }
}
