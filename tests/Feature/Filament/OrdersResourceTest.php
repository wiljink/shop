<?php

namespace Tests\Feature\Filament;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrdersResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_it_lists_orders_with_customer_and_peso_total(): void
    {
        $order = Order::factory()->create(['total' => 1234.5]);

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords([$order])
            ->assertSee($order->user->name)
            ->assertSee('₱1,234.50');
    }

    public function test_it_filters_orders_by_status(): void
    {
        $pending = Order::factory()->create();
        $paid = Order::factory()->paid()->create();

        Livewire::test(ListOrders::class)
            ->filterTable('status', OrderStatus::Paid->value)
            ->assertCanSeeTableRecords([$paid])
            ->assertCanNotSeeTableRecords([$pending]);
    }

    public function test_employees_are_not_offered_as_order_customers(): void
    {
        $employee = User::factory()->employee()->create();
        $product = Product::factory()->create();

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $employee->id,
                'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10]],
            ])
            ->call('create')
            ->assertHasFormErrors(['user_id']);

        $this->assertSame(0, Order::count());
    }

    public function test_it_creates_an_order_with_items_and_totals(): void
    {
        $customer = User::factory()->create();
        $first = Product::factory()->create(['name' => 'Mug', 'price' => 100]);
        $second = Product::factory()->create(['name' => 'Cap', 'price' => 250.5]);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => $customer->id,
                'items' => [
                    ['product_id' => $first->id, 'quantity' => 2, 'unit_price' => 100],
                    ['product_id' => $second->id, 'quantity' => 1, 'unit_price' => 250.5],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::with('items')->firstOrFail();

        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertMatchesRegularExpression('/^ORD-\d{8}$/', $order->number);
        $this->assertNotNull($order->placed_at);
        $this->assertSame('450.50', $order->total);
        $this->assertSame('450.50', $order->subtotal);
        $this->assertEqualsCanonicalizing(['Mug', 'Cap'], $order->items->pluck('product_name')->all());
        $this->assertSame('200.00', $order->items->firstWhere('product_id', $first->id)->line_total);
    }

    public function test_it_updates_items_and_recalculates_totals(): void
    {
        $order = Order::factory()->create();
        $product = Product::factory()->create(['price' => 100]);
        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $order->recalculateTotals();

        Livewire::test(EditOrder::class, ['record' => $order->getKey()])
            ->fillForm([
                'items' => [
                    "record-{$item->id}" => ['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 100],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $order->refresh();

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('300.00', $order->total);
        $this->assertSame('300.00', $item->refresh()->line_total);
    }

    public function test_it_rejects_an_order_without_items(): void
    {
        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => User::factory()->create()->id,
                'items' => [],
            ])
            ->call('create')
            ->assertHasFormErrors(['items']);

        $this->assertSame(0, Order::count());
    }

    public function test_it_rejects_the_same_product_twice(): void
    {
        $product = Product::factory()->create();

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'user_id' => User::factory()->create()->id,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10],
                    ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 10],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors();

        $this->assertSame(0, Order::count());
    }

    public function test_status_actions_show_only_for_allowed_moves(): void
    {
        $order = Order::factory()->create();

        Livewire::test(ListOrders::class)
            ->assertTableActionVisible('markAsPaid', $order)
            ->assertTableActionVisible('cancel', $order)
            ->assertTableActionHidden('ship', $order)
            ->assertTableActionHidden('markAsDelivered', $order);
    }

    public function test_mark_as_paid_action_moves_the_order(): void
    {
        $order = Order::factory()->create();

        Livewire::test(ListOrders::class)
            ->callTableAction('markAsPaid', $order);

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_edit_page_status_actions_follow_the_rules(): void
    {
        $order = Order::factory()->paid()->create();

        Livewire::test(EditOrder::class, ['record' => $order->getKey()])
            ->assertActionHidden('markAsPaid')
            ->assertActionVisible('ship')
            ->callAction('ship');

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_status_is_not_editable_in_the_form(): void
    {
        $order = Order::factory()->create();

        Livewire::test(EditOrder::class, ['record' => $order->getKey()])
            ->assertFormFieldIsDisabled('status');
    }
}
