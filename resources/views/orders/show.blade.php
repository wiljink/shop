<x-layouts::app :title="__('Order :number', ['number' => $order->number])">
    <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
        <h1 class="mb-2 text-[32px] font-semibold leading-[38px] tracking-tight text-shop-ink">{{ __('Order :number', ['number' => $order->number]) }}</h1>
        <p class="mb-8 text-[15px] text-shop-muted">{{ $order->status->getLabel() }} · {{ $order->placed_at?->format('M j, Y g:i A') }}</p>

        @if (session('order-status'))
            <p role="status" class="mb-6 rounded-[10px] bg-shop-brand-tint px-4 py-3 text-[15px] text-shop-ink">{{ session('order-status') }}</p>
        @endif

        @if (session('order-error'))
            <p role="alert" class="mb-6 rounded-[10px] border border-shop-danger px-4 py-3 text-[15px] text-shop-danger">{{ session('order-error') }}</p>
        @endif

        @foreach ($order->items as $item)
            <div class="flex items-center justify-between gap-4 border-b border-shop-line py-4">
                <div>
                    <h3 class="text-lg font-semibold leading-6 text-shop-ink">{{ $item->product_name }}</h3>
                    <p class="text-[13px] text-shop-muted">₱{{ number_format($item->unit_price, 2) }} × {{ $item->quantity }}</p>
                </div>
                <p class="w-24 text-right text-[15px] font-semibold text-shop-ink">₱{{ number_format($item->line_total, 2) }}</p>
            </div>
        @endforeach

        <p class="mt-6 text-right text-xl font-semibold text-shop-ink">{{ __('Total') }}: ₱{{ number_format($order->total, 2) }}</p>

        @if ($order->status === \App\Enums\OrderStatus::Pending)
            <form method="POST" action="{{ route('orders.pay', $order) }}" class="mt-6 text-right">
                @csrf
                <button type="submit" class="rounded-[10px] bg-shop-brand px-6 py-3 text-[15px] font-semibold text-white hover:opacity-90">
                    {{ __('Pay now') }}
                </button>
            </form>
        @elseif ($order->paid_at)
            <p class="mt-6 text-right text-[15px] text-shop-muted">{{ __('Paid on :date', ['date' => $order->paid_at->format('M j, Y g:i A')]) }}</p>
        @endif

        @if ($order->notes)
            <p class="mt-6 text-[15px] text-shop-muted">{{ __('Notes') }}: {{ $order->notes }}</p>
        @endif

        <a href="{{ route('products.index') }}" class="mt-8 inline-block text-[15px] font-semibold text-shop-brand hover:underline">{{ __('Continue shopping') }}</a>
    </div>
</x-layouts::app>
