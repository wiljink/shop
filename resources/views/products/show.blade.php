<x-layouts::app :title="$product->name">
    <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
        <div class="mb-8 flex items-center justify-between">
            <a href="{{ route('products.index') }}" class="text-[15px] font-semibold text-shop-brand hover:underline">
                &larr; {{ __('Back to products') }}
            </a>
            <a href="{{ route('cart.index') }}" class="text-[15px] font-semibold text-shop-brand hover:underline">
                {{ __('Cart') }} ({{ array_sum(session('cart', [])) }})
            </a>
        </div>

        @if (session('cart-status'))
            <p role="status" class="mb-6 rounded-[10px] bg-shop-brand-tint px-4 py-3 text-[15px] text-shop-ink">{{ session('cart-status') }}</p>
        @endif

        @if (session('cart-error'))
            <p role="alert" class="mb-6 rounded-[10px] border border-shop-danger px-4 py-3 text-[15px] text-shop-danger">{{ session('cart-error') }}</p>
        @endif

        <div class="grid gap-8 md:grid-cols-2">
            <img
                src="{{ $product->sampleImageUrl() }}"
                alt="{{ $product->name }}"
                class="aspect-square w-full rounded-2xl border border-shop-line bg-shop-sunken object-cover"
            >

            <div class="flex flex-col gap-4">
                @if ($product->category)
                    <p class="text-xs font-medium tracking-wide text-shop-muted">{{ $product->category->name }}</p>
                @endif

                <h1 class="text-[32px] font-semibold leading-[38px] tracking-tight text-shop-ink">{{ $product->name }}</h1>

                <p class="text-[22px] font-semibold text-shop-ink">₱{{ number_format($product->price, 2) }}</p>

                <p class="text-sm font-medium {{ $product->stockClasses() }}">{{ $product->stockLabel() }}</p>

                @if ($product->description)
                    <p class="text-[15px] leading-6 text-shop-muted">{{ $product->description }}</p>
                @endif

                <form method="POST" action="{{ route('cart.store', $product) }}">
                    @csrf
                    <button
                        type="submit"
                        @disabled($product->isOutOfStock())
                        class="w-full rounded-[10px] bg-shop-brand px-4 py-3 text-[15px] font-semibold text-shop-brand-ink transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-brand disabled:cursor-not-allowed disabled:opacity-50 md:w-auto md:px-8"
                    >
                        {{ $product->isOutOfStock() ? __('Out of stock') : __('Add to cart') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts::app>
