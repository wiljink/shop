<?php

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

// RefreshDatabase is the only thing that builds the schema on the in-memory SQLite connection.
uses(RefreshDatabase::class);

it('records a history row for moveTo with from, to and the acting user', function () {
    $order = Order::factory()->create();
    $admin = User::factory()->create();

    $order->moveTo(OrderStatus::Paid, $admin);

    // The factory-created order already has its initial row.
    expect($order->statusHistories()->count())->toBe(2);

    $row = $order->statusHistories()->where('to_status', OrderStatus::Paid->value)->sole();

    expect($row->from_status)->toBe(OrderStatus::Pending)
        ->and($row->to_status)->toBe(OrderStatus::Paid)
        ->and($row->changed_by)->toBe($admin->id)
        ->and($row->changedBy->is($admin))->toBeTrue()
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('writes no row and keeps the status when the transition is invalid', function () {
    $order = Order::factory()->create();
    $before = $order->statusHistories()->count();

    expect(fn () => $order->moveTo(OrderStatus::Delivered, User::factory()->create()))
        ->toThrow(InvalidArgumentException::class);

    expect($order->statusHistories()->count())->toBe($before)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('writes an initial null to pending row when an order is created', function () {
    $order = Order::factory()->create();

    expect($order->statusHistories)->toHaveCount(1);

    $row = $order->statusHistories->first();

    expect($row->from_status)->toBeNull()
        ->and($row->to_status)->toBe(OrderStatus::Pending)
        ->and($row->changed_by)->toBeNull()
        ->and($row->created_at)->not->toBeNull();
});

it('records the signed-in user on the initial row and on moveTo by default', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $order = Order::factory()->create();
    $order->moveTo(OrderStatus::Paid);

    expect($order->statusHistories()->pluck('changed_by')->all())->toBe([$user->id, $user->id]);
});

it('keeps the row with a null actor when the acting user is deleted', function () {
    $order = Order::factory()->create();
    $admin = User::factory()->create();
    $order->moveTo(OrderStatus::Paid, $admin);

    expect($admin->statusChanges()->count())->toBe(1);

    expect(DB::selectOne('PRAGMA foreign_keys')->foreign_keys)->toBe(1);

    $admin->delete();

    $row = $order->statusHistories()->where('to_status', OrderStatus::Paid->value)->first();

    expect($row)->not->toBeNull()
        ->and($row->to_status)->toBe(OrderStatus::Paid)
        ->and($row->changed_by)->toBeNull();
});

it('deletes the history rows with the order', function () {
    $order = Order::factory()->create();
    $order->moveTo(OrderStatus::Paid, User::factory()->create());

    expect(OrderStatusHistory::where('order_id', $order->id)->count())->toBe(2);

    $order->delete();

    expect(OrderStatusHistory::where('order_id', $order->id)->count())->toBe(0);
});

it('refuses a stale model whose stored status already changed, writing one row only', function () {
    $order = Order::factory()->create();
    $stale = Order::findOrFail($order->id);
    $admin = User::factory()->create();

    $order->moveTo(OrderStatus::Paid, $admin);

    expect(fn () => $stale->moveTo(OrderStatus::Cancelled, $admin))
        ->toThrow(InvalidArgumentException::class);

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->statusHistories()->where('to_status', OrderStatus::Cancelled->value)->count())->toBe(0)
        ->and($order->statusHistories()->where('to_status', OrderStatus::Paid->value)->count())->toBe(1);
});

it('writes extra attributes in the same update as the status', function () {
    $order = Order::factory()->create();

    $order->moveTo(OrderStatus::Paid, attributes: ['paid_at' => now()]);

    expect($order->fresh()->paid_at)->not->toBeNull()
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('dispatches OrderStatusChanged on a move and not on a refused one', function () {
    Event::fake([OrderStatusChanged::class]);
    $order = Order::factory()->create();

    expect(fn () => $order->moveTo(OrderStatus::Delivered))->toThrow(InvalidArgumentException::class);
    Event::assertNotDispatched(OrderStatusChanged::class);

    $order->moveTo(OrderStatus::Paid);
    Event::assertDispatched(OrderStatusChanged::class, fn ($e) => $e->from === OrderStatus::Pending && $e->to === OrderStatus::Paid);
});
