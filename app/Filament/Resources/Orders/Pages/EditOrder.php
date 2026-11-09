<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\OrderCouponActions;
use App\Filament\Resources\Orders\Actions\OrderStatusActions;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function afterSave(): void
    {
        $order = $this->getRecord();

        if ($order instanceof Order) {
            $order->recalculateTotals();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ...OrderCouponActions::make(),
            ...OrderStatusActions::make(),
            DeleteAction::make(),
        ];
    }
}
