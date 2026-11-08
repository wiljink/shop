@php($isPaid = $order->status !== \App\Enums\OrderStatus::Pending)

<x-layouts::app :title="__('Order confirmation')">
    <div class="mx-auto flex w-full max-w-xl flex-col items-center gap-6 px-4 py-12 text-center">
        @if ($isPaid)
            <div class="flex size-16 items-center justify-center rounded-full bg-green-100 text-green-600 dark:bg-green-900/40 dark:text-green-400">
                <flux:icon.check class="size-8" />
            </div>

            <div class="space-y-2">
                <flux:heading size="xl" level="1">{{ __('Thank you! Your order is now processing.') }}</flux:heading>
                <flux:text>{{ __('We received your payment. We will email you at :email when your order ships.', ['email' => auth()->user()->email]) }}</flux:text>
            </div>

            <div class="flex flex-wrap justify-center gap-2">
                <flux:badge color="green">{{ __('Payment: Paid') }}</flux:badge>
                <flux:badge color="blue">{{ __('Status: :status', ['status' => $order->status->getLabel()]) }}</flux:badge>
            </div>
        @else
            <div class="flex size-16 items-center justify-center rounded-full bg-zinc-100 text-zinc-500 dark:bg-zinc-800">
                <flux:icon.clock class="size-8" />
            </div>

            <div class="space-y-2">
                <flux:heading size="xl" level="1">{{ __('We are confirming your payment.') }}</flux:heading>
                <flux:text>{{ __('This usually takes a few seconds. Refresh this page to check again.') }}</flux:text>
            </div>

            <flux:button :href="route('orders.confirmation', $order)" icon="arrow-path">{{ __('Refresh') }}</flux:button>
        @endif

        <flux:card class="w-full space-y-3 text-left">
            <div class="flex justify-between gap-4">
                <flux:text>{{ __('Order no.') }}</flux:text>
                <flux:heading>{{ $order->number }}</flux:heading>
            </div>

            <flux:separator />

            @foreach ($order->items as $item)
                <div class="flex justify-between gap-4">
                    <flux:text>{{ $item->product_name }} × {{ $item->quantity }}</flux:text>
                    <flux:text class="tabular-nums">₱{{ number_format($item->line_total, 2) }}</flux:text>
                </div>
            @endforeach

            <flux:separator />

            @if ($order->discount > 0)
                <div class="flex justify-between gap-4">
                    <flux:text>{{ __('Discount') }}</flux:text>
                    <flux:text class="tabular-nums">−₱{{ number_format($order->discount, 2) }}</flux:text>
                </div>
            @endif

            <div class="flex justify-between gap-4">
                <flux:heading>{{ $isPaid ? __('Total paid') : __('Total') }}</flux:heading>
                <flux:heading class="tabular-nums">₱{{ number_format($order->total, 2) }}</flux:heading>
            </div>
        </flux:card>

        <flux:button variant="primary" :href="$dashboardUrl">{{ __('Back to dashboard') }}</flux:button>
    </div>
</x-layouts::app>
