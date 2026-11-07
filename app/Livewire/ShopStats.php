<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class ShopStats extends StatsOverviewWidget
{
    protected static ?int $sort = -1;

    protected function getStats(): array
    {
        $paidRevenue = Order::query()
            ->where('status', OrderStatus::Paid)
            ->sum('total');

        return [
            Stat::make('Paid revenue', Number::currency((float) $paidRevenue, in: 'PHP'))
                ->description('From orders with Paid status')
                ->color('success'),
            Stat::make('Orders today', Order::query()->whereDate('created_at', today())->count())
                ->description('Created since midnight')
                ->color('info'),
            Stat::make('Pending orders', Order::query()->where('status', OrderStatus::Pending)->count())
                ->description('Awaiting payment')
                ->color('warning'),
        ];
    }
}
