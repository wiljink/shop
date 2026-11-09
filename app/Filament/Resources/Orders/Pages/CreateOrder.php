<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['number'] = Order::generateNumber();
        $data['placed_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        $order = $this->getRecord();

        if ($order instanceof Order) {
            $order->recalculateTotals();
        }
    }
}
