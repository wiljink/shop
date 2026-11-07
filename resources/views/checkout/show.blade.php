<x-layouts::app :title="__('Checkout')">
    <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
        <h1 class="mb-8 text-[32px] font-semibold leading-[38px] tracking-tight text-shop-ink">{{ __('Checkout') }}</h1>

        @foreach ($lines as $line)
            <div class="flex items-center justify-between gap-4 border-b border-shop-line py-4">
                <div>
                    <h3 class="text-lg font-semibold leading-6 text-shop-ink">{{ $line['product']->name }}</h3>
                    <p class="text-[13px] text-shop-muted">₱{{ number_format($line['product']->price, 2) }} × {{ $line['quantity'] }}</p>
                </div>
                <p class="w-24 text-right text-[15px] font-semibold text-shop-ink">₱{{ number_format($line['total'], 2) }}</p>
            </div>
        @endforeach

        <p class="mt-6 text-right text-xl font-semibold text-shop-ink">{{ __('Total') }}: ₱{{ number_format($total, 2) }}</p>

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 max-w-xl">
            @csrf

            <label for="notes" class="mb-2 block text-[15px] font-semibold text-shop-ink">{{ __('Order notes (optional)') }}</label>
            <textarea
                id="notes"
                name="notes"
                rows="3"
                maxlength="500"
                class="w-full rounded-md border border-shop-muted bg-shop-raised px-3 py-2 text-[15px] text-shop-ink"
            >{{ old('notes') }}</textarea>
            @error('notes')
                <p role="alert" class="mt-2 text-[13px] text-shop-danger">{{ $message }}</p>
            @enderror

            <button type="submit" class="mt-6 rounded-[10px] bg-shop-brand px-6 py-3 text-[15px] font-semibold text-white hover:opacity-90">
                {{ __('Place order') }}
            </button>
        </form>

        <a href="{{ route('cart.index') }}" class="mt-8 inline-block text-[15px] font-semibold text-shop-brand hover:underline">{{ __('Back to cart') }}</a>
    </div>
</x-layouts::app>
