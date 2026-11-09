<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class OrdersByStatusChart extends ApexChartWidget
{
    protected static ?string $chartId = 'ordersByStatusChart';

    protected static ?string $heading = 'Orders by status';

    protected static ?int $sort = 2;

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statuses = OrderStatus::cases();

        return [
            'chart' => [
                'type' => 'donut',
                'height' => 300,
            ],
            'series' => array_map(fn (OrderStatus $status): int => (int) ($counts[$status->value] ?? 0), $statuses),
            'labels' => array_map(fn (OrderStatus $status): string => $status->getLabel(), $statuses),
            'legend' => [
                'labels' => [
                    'fontFamily' => 'inherit',
                ],
            ],
        ];
    }
}
