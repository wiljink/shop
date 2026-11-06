@php
    $money = fn (float $amount): string => '$'.number_format($amount, 2);

    $delta = function (float|int $current, float|int $previous): ?array {
        if ($previous == 0) {
            return null;
        }

        $percent = ($current - $previous) / $previous * 100;

        return [
            'text' => ($percent >= 0 ? '▲ +' : '▼ ').number_format($percent, 0).'%',
            'class' => $percent >= 0 ? 'text-shop-success' : 'text-shop-danger',
        ];
    };

    $maxProductRevenue = max($products->max(fn ($product) => max($product['current'], $product['previous'])) ?? 0, 1);

    $tiles = [
        ['label' => __('Sales today'), 'value' => $money($todayRevenue), 'delta' => $delta($todayRevenue, $yesterdayRevenue)],
        ['label' => __('Orders today'), 'value' => number_format($todayOrderCount), 'delta' => $delta($todayOrderCount, $yesterdayOrderCount)],
        ['label' => __('Units sold today'), 'value' => number_format($todayUnits), 'delta' => $delta($todayUnits, $yesterdayUnits)],
    ];
@endphp

<x-layouts::app :title="__('Dashboard')">
    <livewire:pages::teams.pending-invitations-modal />

    <div class="flex w-full flex-1 flex-col gap-6">
        <h1 class="text-[32px] font-semibold leading-[38px] tracking-tight text-shop-ink">{{ __('Sales dashboard') }}</h1>

        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($tiles as $tile)
                <div class="rounded-2xl border border-shop-line bg-shop-raised p-4 shadow-shop-card">
                    <p class="text-[13px] text-shop-muted">{{ $tile['label'] }}</p>
                    <p class="mt-2 text-[32px] font-semibold leading-[38px] tracking-tight text-shop-ink">{{ $tile['value'] }}</p>
                    <p class="mt-2 text-[13px]">
                        @if ($tile['delta'])
                            <span class="font-semibold {{ $tile['delta']['class'] }}">{{ $tile['delta']['text'] }}</span>
                            <span class="text-shop-muted">{{ __('vs yesterday') }}</span>
                        @else
                            <span class="text-shop-muted">{{ __('No sales yesterday to compare') }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </div>

        <section class="rounded-2xl border border-shop-line bg-shop-raised p-4 shadow-shop-card md:p-6" aria-labelledby="daily-heading">
            <h2 id="daily-heading" class="text-lg font-semibold text-shop-ink">{{ __('Sales, last 14 days') }}</h2>
            <p class="text-[13px] text-shop-muted">{{ __('Today is highlighted. Cancelled and unpaid orders are not counted.') }}</p>

            <div class="mt-6 flex h-56 items-end gap-2" role="list">
                @foreach ($daily as $day)
                    <div role="listitem" tabindex="0" class="group relative flex h-full flex-1 flex-col justify-end outline-none">
                        <div
                            class="w-full rounded-t-md {{ $day['isToday'] ? 'bg-shop-accent' : 'bg-shop-brand' }} group-hover:opacity-80 group-focus:opacity-80"
                            style="height: {{ max($day['revenue'] / $maxDailyRevenue * 100, $day['revenue'] > 0 ? 2 : 0) }}%"
                        ></div>
                        <span class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-shop-ink px-2 py-1 text-xs text-shop-surface group-hover:block group-focus:block">
                            {{ $day['date']->format('M j') }}: {{ $money($day['revenue']) }}
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-2 text-[11px] text-shop-muted">
                @foreach ($daily as $day)
                    <span class="flex-1 text-center {{ $day['isToday'] ? 'font-semibold text-shop-ink' : '' }}">{{ $day['date']->format($loop->first || $loop->last || $day['date']->day === 1 ? 'M j' : 'j') }}</span>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-shop-line bg-shop-raised p-4 shadow-shop-card md:p-6" aria-labelledby="products-heading">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 id="products-heading" class="text-lg font-semibold text-shop-ink">{{ __('Products compared') }}</h2>
                    <p class="text-[13px] text-shop-muted">{{ __('Revenue in the last 7 days against the 7 days before. Top :count products.', ['count' => $products->count()]) }}</p>
                </div>
                <ul class="flex gap-4 text-[13px] text-shop-ink">
                    <li class="flex items-center gap-2"><span class="size-3 rounded-sm bg-shop-brand"></span>{{ __('Last 7 days') }}</li>
                    <li class="flex items-center gap-2"><span class="size-3 rounded-sm bg-shop-line-strong"></span>{{ __('Previous 7 days') }}</li>
                </ul>
            </div>

            @if ($products->isEmpty())
                <p class="mt-6 text-[15px] text-shop-muted">{{ __('No sales in the last 14 days yet.') }}</p>
            @else
                <div class="mt-6 space-y-4">
                    @foreach ($products as $product)
                        <div class="grid items-center gap-x-4 gap-y-1 md:grid-cols-[10rem_1fr]">
                            <p class="truncate text-[15px] font-semibold text-shop-ink">{{ $product['name'] }}</p>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2" title="{{ __('Last 7 days') }}: {{ $money($product['current']) }}">
                                    <div class="h-3 rounded-r-md bg-shop-brand" style="width: {{ $product['current'] / $maxProductRevenue * 100 }}%"></div>
                                    <span class="text-[13px] text-shop-ink">{{ $money($product['current']) }}</span>
                                </div>
                                <div class="flex items-center gap-2" title="{{ __('Previous 7 days') }}: {{ $money($product['previous']) }}">
                                    <div class="h-3 rounded-r-md bg-shop-line-strong" style="width: {{ $product['previous'] / $maxProductRevenue * 100 }}%"></div>
                                    <span class="text-[13px] text-shop-muted">{{ $money($product['previous']) }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-8 overflow-x-auto">
                    <table class="w-full text-left text-[13px]">
                        <thead class="text-shop-muted">
                            <tr class="border-b border-shop-line">
                                <th class="py-2 pe-4 font-medium">{{ __('Product') }}</th>
                                <th class="py-2 pe-4 text-right font-medium">{{ __('Today') }}</th>
                                <th class="py-2 pe-4 text-right font-medium">{{ __('Last 7 days') }}</th>
                                <th class="py-2 pe-4 text-right font-medium">{{ __('Previous 7 days') }}</th>
                                <th class="py-2 text-right font-medium">{{ __('Change') }}</th>
                            </tr>
                        </thead>
                        <tbody class="text-shop-ink">
                            @foreach ($products as $product)
                                @php($change = $delta($product['current'], $product['previous']))
                                <tr class="border-b border-shop-line last:border-0">
                                    <td class="py-2 pe-4">{{ $product['name'] }}</td>
                                    <td class="py-2 pe-4 text-right">{{ $money($product['today']) }}</td>
                                    <td class="py-2 pe-4 text-right">{{ $money($product['current']) }}</td>
                                    <td class="py-2 pe-4 text-right">{{ $money($product['previous']) }}</td>
                                    <td class="py-2 text-right font-semibold {{ $change['class'] ?? 'text-shop-muted' }}">{{ $change['text'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layouts::app>
