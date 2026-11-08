<?php

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Listeners\SendOrderStatusUpdatedNotification;
use App\Models\Order;
use App\Notifications\OrderStatusUpdated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('dispatches OrderStatusChanged when an order moves status', function () {
    Event::fake([OrderStatusChanged::class]);
    $order = Order::factory()->create();

    $order->moveTo(OrderStatus::Paid);

    Event::assertDispatched(OrderStatusChanged::class, fn ($event) => $event->order->is($order)
        && $event->from === OrderStatus::Pending
        && $event->to === OrderStatus::Paid);
});

it('does not dispatch the event for an invalid transition', function () {
    Event::fake([OrderStatusChanged::class]);
    $order = Order::factory()->create();

    expect(fn () => $order->moveTo(OrderStatus::Delivered))->toThrow(InvalidArgumentException::class);

    Event::assertNotDispatched(OrderStatusChanged::class);
});

it('queues the listener', function () {
    expect(new SendOrderStatusUpdatedNotification)->toBeInstanceOf(ShouldQueue::class);
});

it('emails the customer with the order number, new status and link', function () {
    Notification::fake();
    $order = Order::factory()->create();

    $order->moveTo(OrderStatus::Paid);

    Notification::assertSentTo($order->user, OrderStatusUpdated::class, function ($notification, $channels) use ($order) {
        $mail = $notification->toMail($order->user);

        expect($channels)->toBe(['mail'])
            ->and($mail->subject)->toContain($order->number, 'Paid')
            ->and($mail->actionUrl)->toBe(route('orders.show', $order));

        return true;
    });
});

it('uses a friendlier message for cancelled orders', function () {
    Notification::fake();
    $order = Order::factory()->create();

    $order->moveTo(OrderStatus::Cancelled);

    Notification::assertSentTo($order->user, OrderStatusUpdated::class, function ($notification) use ($order) {
        $lines = implode(' ', $notification->toMail($order->user)->introLines);

        expect($lines)->toContain("We're sorry")->toContain($order->number);

        return true;
    });
});
