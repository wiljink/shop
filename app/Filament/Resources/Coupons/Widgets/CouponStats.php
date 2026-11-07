<?php

namespace App\Filament\Resources\Coupons\Widgets;

use App\Models\Coupon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CouponStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Active coupons', Coupon::query()->active()->count())
                ->description('Switched on and not expired')
                ->color('success'),
            Stat::make('Near expiry', Coupon::query()->nearExpiry()->count())
                ->description('Active coupons expiring within 7 days')
                ->color('warning'),
        ];
    }
}
