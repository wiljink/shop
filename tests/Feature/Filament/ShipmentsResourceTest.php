<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shipments\Pages\CreateShipment;
use App\Filament\Resources\Shipments\Pages\EditShipment;
use App\Filament\Resources\Shipments\Pages\ListShipments;
use App\Filament\Resources\Shipments\Pages\ViewShipment;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShipmentsResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_shipment_belongs_to_an_order(): void
    {
        $order = Order::factory()->create();
        $shipment = Shipment::factory()->for($order)->create();

        $this->assertTrue($shipment->order->is($order));
        $this->assertTrue($order->shipments->first()->is($shipment));
    }

    public function test_list_shows_the_order_number_not_its_id(): void
    {
        $shipment = Shipment::factory()->create();

        Livewire::test(ListShipments::class)
            ->assertCanSeeTableRecords([$shipment])
            ->assertTableColumnStateSet('order.number', $shipment->order->number, $shipment);
    }

    public function test_it_filters_by_order_courier_and_shipped_state(): void
    {
        $lbc = Shipment::factory()->create(['courier' => 'LBC Express']);
        $ninja = Shipment::factory()->pending()->create(['courier' => 'Ninja Van']);

        Livewire::test(ListShipments::class)
            ->filterTable('order', $lbc->order_id)
            ->assertCanSeeTableRecords([$lbc])
            ->assertCanNotSeeTableRecords([$ninja]);

        Livewire::test(ListShipments::class)
            ->filterTable('courier', 'Ninja Van')
            ->assertCanSeeTableRecords([$ninja])
            ->assertCanNotSeeTableRecords([$lbc]);

        Livewire::test(ListShipments::class)
            ->filterTable('shipped', false)
            ->assertCanSeeTableRecords([$ninja])
            ->assertCanNotSeeTableRecords([$lbc]);
    }

    public function test_it_filters_by_shipped_date_range(): void
    {
        $old = Shipment::factory()->create(['shipped_at' => '2026-01-10']);
        $recent = Shipment::factory()->create(['shipped_at' => '2026-03-10']);

        Livewire::test(ListShipments::class)
            ->filterTable('shipped_at', ['shipped_at_from' => '2026-03-01', 'shipped_at_until' => '2026-03-31'])
            ->assertCanSeeTableRecords([$recent])
            ->assertCanNotSeeTableRecords([$old]);
    }

    public function test_can_create_a_shipment(): void
    {
        $order = Order::factory()->create();

        Livewire::test(CreateShipment::class)
            ->fillForm(['order_id' => $order->id, 'courier' => 'J&T Express', 'tracking_number' => 'JT1234567890'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('shipments', ['order_id' => $order->id, 'tracking_number' => 'JT1234567890']);
    }

    public function test_create_validates_required_and_unique_fields(): void
    {
        $existing = Shipment::factory()->create();

        Livewire::test(CreateShipment::class)
            ->fillForm(['order_id' => null, 'courier' => null, 'tracking_number' => $existing->tracking_number])
            ->call('create')
            ->assertHasFormErrors(['order_id' => 'required', 'courier' => 'required', 'tracking_number' => 'unique']);
    }

    public function test_can_edit_a_shipment(): void
    {
        $shipment = Shipment::factory()->pending()->create();

        Livewire::test(EditShipment::class, ['record' => $shipment->getKey()])
            ->fillForm(['shipped_at' => '2026-03-10 09:00:00'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotNull($shipment->fresh()->shipped_at);
    }

    public function test_view_page_loads(): void
    {
        $shipment = Shipment::factory()->create();

        Livewire::test(ViewShipment::class, ['record' => $shipment->getKey()])
            ->assertSuccessful()
            ->assertSee($shipment->tracking_number);
    }

    public function test_can_delete_a_shipment(): void
    {
        $shipment = Shipment::factory()->create();

        Livewire::test(ListShipments::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($shipment));

        $this->assertModelMissing($shipment);
    }
}
