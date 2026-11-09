<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonInterface;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class RevenueChart extends ApexChartWidget
{
    protected static ?string $chartId = 'revenueChart';

    protected static ?string $heading = 'Revenue, last 30 days';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        $start = now()->subDays(29)->startOfDay();

        $totals = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->where('placed_at', '>=', $start)
            ->get(['placed_at', 'total'])
            ->groupBy(fn (Order $order): string => $order->placed_at->toDateString())
            ->map(fn ($orders): float => round((float) $orders->sum('total'), 2));

        $days = collect(range(0, 29))->map(fn (int $offset): CarbonInterface => $start->addDays($offset));

        return [
            'chart' => [
                'type' => 'area',
                'height' => 300,
            ],
            'series' => [
                [
                    'name' => 'Revenue',
                    'data' => $days->map(fn (CarbonInterface $day): float => $totals[$day->toDateString()] ?? 0.0)->all(),
                ],
            ],
            'xaxis' => [
                'categories' => $days->map(fn (CarbonInterface $day): string => $day->format('M j'))->all(),
                'labels' => ['style' => ['fontFamily' => 'inherit']],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => ['fontFamily' => 'inherit'],
                ],
            ],
            'dataLabels' => ['enabled' => false],
            'stroke' => ['curve' => 'smooth'],
            'colors' => ['#f59e0b'],
        ];
    }
}
