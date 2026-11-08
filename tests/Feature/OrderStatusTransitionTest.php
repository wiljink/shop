<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('moves an order along an allowed transition', function () {
    $order = Order::factory()->create();

    $order->moveTo(OrderStatus::Paid);

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(OrderStatus::Pending->allowedNext())->toBe([OrderStatus::Paid, OrderStatus::Cancelled]);
});

it('refuses an invalid transition and leaves the status untouched', function () {
    $order = Order::factory()->create();

    expect(fn () => $order->moveTo(OrderStatus::Delivered))
        ->toThrow(InvalidArgumentException::class);

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and(OrderStatus::Pending->canMoveTo(OrderStatus::Delivered))->toBeFalse();
});
