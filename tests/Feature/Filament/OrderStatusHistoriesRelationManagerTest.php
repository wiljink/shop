<?php

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\RelationManagers\StatusHistoriesRelationManager;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->superAdmin()->create());
});

function historyManager(Order $order)
{
    return Livewire::test(StatusHistoriesRelationManager::class, [
        'ownerRecord' => $order,
        'pageClass' => EditOrder::class,
    ]);
}

it('lists history rows newest first', function () {
    $order = Order::factory()->create();
    $order->statusHistories()->delete();

    $oldest = OrderStatusHistory::factory()->for($order)->initial()->bySystem()->create(['created_at' => now()->subDays(3)]);
    $middle = OrderStatusHistory::factory()->for($order)->create(['created_at' => now()->subDays(2)]);
    $newest = OrderStatusHistory::factory()->for($order)->create([
        'from_status' => OrderStatus::Paid,
        'to_status' => OrderStatus::Shipped,
        'created_at' => now()->subDay(),
    ]);

    historyManager($order)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$newest, $middle, $oldest], inOrder: true);
});

it('shows the Created and System placeholders and the actor name', function () {
    $order = Order::factory()->create();
    $order->statusHistories()->delete();

    $initial = OrderStatusHistory::factory()->for($order)->initial()->bySystem()->create();
    $actor = User::factory()->create(['name' => 'Alice Admin']);
    $changed = OrderStatusHistory::factory()->for($order)->create(['changed_by' => $actor->id]);

    historyManager($order)
        ->assertCanSeeTableRecords([$initial, $changed])
        ->assertSee('Created')
        ->assertSee('System')
        ->assertTableColumnStateSet('from_status', null, record: $initial)
        ->assertTableColumnStateSet('changedBy.name', null, record: $initial)
        ->assertTableColumnStateSet('changedBy.name', 'Alice Admin', record: $changed)
        ->assertSee('Alice Admin');
});

it('shows no placeholders when every row has a source status and an actor', function () {
    $order = Order::factory()->create();
    $order->statusHistories()->delete();
    OrderStatusHistory::factory()->for($order)->create();

    historyManager($order)->assertDontSee('Created')->assertDontSee('System');
});

it('is read-only with no create, edit or delete actions', function () {
    $order = Order::factory()->create();
    $row = $order->statusHistories()->first();

    historyManager($order)
        ->assertTableActionDoesNotExist('create')
        ->assertTableActionDoesNotExist('edit', record: $row)
        ->assertTableActionDoesNotExist('delete', record: $row)
        ->assertTableBulkActionDoesNotExist('delete');
});

it('only lists the rows of its own order', function () {
    $order = Order::factory()->create();
    $other = Order::factory()->create();

    historyManager($order)
        ->assertCanSeeTableRecords($order->statusHistories)
        ->assertCanNotSeeTableRecords($other->statusHistories);
});
