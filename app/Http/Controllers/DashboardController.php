<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    private const DAYS = 14;

    private const TOP_PRODUCTS = 8;

    public function __invoke(): View
    {
        $today = CarbonImmutable::today();
        $firstDay = $today->subDays(self::DAYS - 1);
        $currentWeekStart = $today->subDays(6);

        $orders = Order::query()
            ->whereIn('status', [OrderStatus::Paid, OrderStatus::Shipped, OrderStatus::Delivered])
            ->where('placed_at', '>=', $firstDay)
            ->with('items')
            ->get();

        $ordersByDay = $orders->groupBy(fn (Order $order): string => $order->placed_at->toDateString());

        $daily = collect(range(0, self::DAYS - 1))->map(function (int $offset) use ($firstDay, $ordersByDay, $today): array {
            $date = $firstDay->addDays($offset);

            return [
                'date' => $date,
                'revenue' => (float) $ordersByDay->get($date->toDateString(), collect())->sum('total'),
                'isToday' => $date->equalTo($today),
            ];
        });

        $todayOrders = $ordersByDay->get($today->toDateString(), collect());
        $yesterdayOrders = $ordersByDay->get($today->subDay()->toDateString(), collect());

        return view('dashboard', [
            'daily' => $daily,
            'maxDailyRevenue' => max($daily->max('revenue'), 1),
            'todayRevenue' => (float) $todayOrders->sum('total'),
            'yesterdayRevenue' => (float) $yesterdayOrders->sum('total'),
            'todayOrderCount' => $todayOrders->count(),
            'yesterdayOrderCount' => $yesterdayOrders->count(),
            'todayUnits' => $this->unitsSold($todayOrders),
            'yesterdayUnits' => $this->unitsSold($yesterdayOrders),
            'products' => $this->productComparison($orders, $today, $currentWeekStart),
        ]);
    }

    /**
     * @param  Collection<int, Order>  $orders
     */
    private function unitsSold(Collection $orders): int
    {
        return (int) $orders->flatMap->items->sum('quantity');
    }

    /**
     * Revenue per product: today, the last 7 days and the 7 days before that.
     *
     * @param  Collection<int, Order>  $orders
     * @return Collection<int, array{name: string, today: float, current: float, previous: float, change: float|null}>
     */
    private function productComparison(Collection $orders, CarbonImmutable $today, CarbonImmutable $currentWeekStart): Collection
    {
        $rows = [];

        foreach ($orders as $order) {
            $isToday = $order->placed_at->isSameDay($today);
            $isCurrentWeek = $order->placed_at->greaterThanOrEqualTo($currentWeekStart);

            /** @var OrderItem $item */
            foreach ($order->items as $item) {
                $rows[$item->product_id] ??= ['name' => $item->product_name, 'today' => 0.0, 'current' => 0.0, 'previous' => 0.0];
                $line = (float) $item->line_total;

                $rows[$item->product_id]['today'] += $isToday ? $line : 0;
                $rows[$item->product_id][$isCurrentWeek ? 'current' : 'previous'] += $line;
            }
        }

        return collect($rows)
            ->map(fn (array $row): array => [...$row,
                'change' => $row['previous'] > 0 ? ($row['current'] - $row['previous']) / $row['previous'] * 100 : null,
            ])
            ->sortByDesc('current')
            ->take(self::TOP_PRODUCTS)
            ->values();
    }
}
