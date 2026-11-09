<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

// RefreshDatabase is the only thing that builds the schema on the in-memory SQLite connection.
uses(RefreshDatabase::class);

function pendingOrderWorth(string $lineTotal): Order
{
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create([
        'unit_price' => $lineTotal,
        'quantity' => 1,
        'line_total' => $lineTotal,
    ]);
    $order->recalculateTotals();

    return $order->fresh();
}

it('subtracts the coupon from a pending order total', function () {
    $order = pendingOrderWorth('500.00');
    $coupon = Coupon::factory()->create(['is_active' => true, 'expires_at' => null, 'discount_amount' => '150.00']);

    $order->applyCoupon($coupon);

    expect($order->fresh())
        ->coupon_id->toBe($coupon->id)
        ->subtotal->toBe('500.00')
        ->discount->toBe('150.00')
        ->total->toBe('350.00');
});

it('never lets the discount push the total below zero', function () {
    $order = pendingOrderWorth('100.00');
    $coupon = Coupon::factory()->create(['is_active' => true, 'expires_at' => null, 'discount_amount' => '500.00']);

    $order->applyCoupon($coupon);

    expect($order->fresh())->discount->toBe('100.00')->total->toBe('0.00');
});

it('replaces the previous coupon instead of stacking', function () {
    $order = pendingOrderWorth('500.00');
    $first = Coupon::factory()->create(['is_active' => true, 'expires_at' => null, 'discount_amount' => '100.00']);
    $second = Coupon::factory()->create(['is_active' => true, 'expires_at' => null, 'discount_amount' => '50.00']);

    $order->applyCoupon($first);
    $order->applyCoupon($second);

    expect($order->fresh())->coupon_id->toBe($second->id)->discount->toBe('50.00')->total->toBe('450.00');
});

it('restores the total when the coupon is removed', function () {
    $order = pendingOrderWorth('500.00');
    $order->applyCoupon(Coupon::factory()->create(['is_active' => true, 'expires_at' => null, 'discount_amount' => '100.00']));

    $order->removeCoupon();

    expect($order->fresh())->coupon_id->toBeNull()->discount->toBe('0.00')->total->toBe('500.00');
});

it('refuses inactive and expired coupons', function (Coupon $coupon) {
    $order = pendingOrderWorth('500.00');

    expect(fn () => $order->applyCoupon($coupon))->toThrow(InvalidArgumentException::class);
    expect($order->fresh())->coupon_id->toBeNull()->total->toBe('500.00');
})->with([
    'inactive' => fn () => Coupon::factory()->inactive()->create(),
    'expired' => fn () => Coupon::factory()->expired()->create(['is_active' => true]),
]);

it('refuses to apply or remove a coupon once the order is not pending', function () {
    $order = pendingOrderWorth('500.00');
    $order->moveTo(OrderStatus::Paid);
    $coupon = Coupon::factory()->create(['is_active' => true, 'expires_at' => null]);

    expect(fn () => $order->fresh()->applyCoupon($coupon))->toThrow(InvalidArgumentException::class);
    expect(fn () => $order->fresh()->removeCoupon())->toThrow(InvalidArgumentException::class);
    expect($order->fresh())->coupon_id->toBeNull()->total->toBe('500.00');
});

it('keeps the discount when the order is recalculated', function () {
    $order = pendingOrderWorth('500.00');
    $order->applyCoupon(Coupon::factory()->create(['is_active' => true, 'expires_at' => null, 'discount_amount' => '100.00']));

    $order->recalculateTotals();

    expect($order->fresh())->total->toBe('400.00');
});

it('clears the coupon from the order when the coupon is deleted', function () {
    $order = pendingOrderWorth('500.00');
    $coupon = Coupon::factory()->create(['is_active' => true, 'expires_at' => null]);
    $order->applyCoupon($coupon);

    $coupon->delete();

    expect($order->fresh()->coupon_id)->toBeNull();
});

describe('admin actions', function () {
    beforeEach(function () {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    });

    it('applies a coupon from the order page', function () {
        $order = pendingOrderWorth('500.00');
        $coupon = Coupon::factory()->create(['is_active' => true, 'expires_at' => null, 'discount_amount' => '100.00']);

        Livewire::test(EditOrder::class, ['record' => $order->getKey()])
            ->assertActionVisible('applyCoupon')
            ->assertActionHidden('removeCoupon')
            ->callAction('applyCoupon', ['coupon_id' => $coupon->id])
            ->assertNotified("Coupon applied to order {$order->number}");

        expect($order->fresh())->coupon_id->toBe($coupon->id)->total->toBe('400.00');
    });

    it('removes the coupon from the order page', function () {
        $order = pendingOrderWorth('500.00');
        $order->applyCoupon(Coupon::factory()->create(['is_active' => true, 'expires_at' => null, 'discount_amount' => '100.00']));

        Livewire::test(EditOrder::class, ['record' => $order->getKey()])
            ->assertActionVisible('removeCoupon')
            ->callAction('removeCoupon');

        expect($order->fresh())->coupon_id->toBeNull()->total->toBe('500.00');
    });

    it('hides the coupon actions on orders that are no longer pending', function () {
        $order = Order::factory()->paid()->create();

        Livewire::test(EditOrder::class, ['record' => $order->getKey()])
            ->assertActionHidden('applyCoupon')
            ->assertActionHidden('removeCoupon');
    });
});
