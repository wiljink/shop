<x-layouts::app :title="__('Cart')">
    <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
        <h1 class="mb-8 text-[32px] font-semibold leading-[38px] tracking-tight text-shop-ink">{{ __('Your cart') }}</h1>

        @if (session('cart-status'))
            <p role="status" class="mb-6 rounded-[10px] bg-shop-brand-tint px-4 py-3 text-[15px] text-shop-ink">{{ session('cart-status') }}</p>
        @endif

        @if (session('cart-error'))
            <p role="alert" class="mb-6 rounded-[10px] border border-shop-danger px-4 py-3 text-[15px] text-shop-danger">{{ session('cart-error') }}</p>
        @endif

        @error('quantity')
            <p role="alert" class="mb-6 rounded-[10px] border border-shop-danger px-4 py-3 text-[15px] text-shop-danger">{{ $message }}</p>
        @enderror

        @forelse ($lines as $line)
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-shop-line py-4">
                <div>
                    <h3 class="text-lg font-semibold leading-6 text-shop-ink">{{ $line['product']->name }}</h3>
                    <p class="text-[13px] text-shop-muted">₱{{ number_format($line['product']->price, 2) }} {{ __('each') }}</p>
                </div>

                <div class="flex items-center gap-4">
                    <form method="POST" action="{{ route('cart.update', $line['product']) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <label for="quantity-{{ $line['product']->id }}" class="sr-only">{{ __('Quantity') }}</label>
                        <input
                            id="quantity-{{ $line['product']->id }}"
                            type="number"
                            name="quantity"
                            value="{{ $line['quantity'] }}"
                            min="1"
                            max="{{ max($line['product']->stock, 1) }}"
                            class="w-20 rounded-md border border-shop-muted bg-shop-raised px-3 py-2 text-[15px] text-shop-ink"
                        >
                        <button type="submit" class="text-[15px] font-semibold text-shop-brand hover:underline">{{ __('Update') }}</button>
                    </form>

                    <form method="POST" action="{{ route('cart.destroy', $line['product']) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-[15px] font-semibold text-shop-danger hover:underline">{{ __('Remove') }}</button>
                    </form>

                    <p class="w-24 text-right text-[15px] font-semibold text-shop-ink">₱{{ number_format($line['total'], 2) }}</p>
                </div>
            </div>
        @empty
            <p class="text-[15px] text-shop-muted">{{ __('Your cart is empty.') }}</p>
        @endforelse

        @if ($lines->isNotEmpty())
            <p class="mt-6 text-right text-xl font-semibold text-shop-ink">{{ __('Total') }}: ₱{{ number_format($total, 2) }}</p>

            <div class="mt-4 text-right">
                <a href="{{ route('checkout.show') }}" class="inline-block rounded-[10px] bg-shop-brand px-6 py-3 text-[15px] font-semibold text-white hover:opacity-90">
                    {{ __('Proceed to checkout') }}
                </a>
            </div>
        @endif

        <a href="{{ route('products.index') }}" class="mt-8 inline-block text-[15px] font-semibold text-shop-brand hover:underline">{{ __('Continue shopping') }}</a>
    </div>
</x-layouts::app>
