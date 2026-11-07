<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    /**
     * Give every shipped or delivered order a shipment, and queue a pending one for paid orders.
     */
    public function run(): void
    {
        Order::whereIn('status', [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Paid])
            ->whereDoesntHave('shipments')
            ->get()
            ->each(function (Order $order): void {
                $factory = Shipment::factory()->for($order);

                if ($order->status === OrderStatus::Paid) {
                    $factory = $factory->pending();
                }

                $factory->create();
            });
    }
}
