@props(['product'])

@php
    $stockLabel = match (true) {
        $product->stock < 1 => __('Out of stock'),
        $product->stock <= 5 => __('Only :count left', ['count' => $product->stock]),
        default => __('In stock'),
    };

    $stockClasses = match (true) {
        $product->stock < 1 => 'text-shop-danger',
        $product->stock <= 5 => 'text-shop-warning',
        default => 'text-shop-success',
    };
@endphp

<article {{ $attributes->class('group flex flex-col overflow-hidden rounded-2xl border border-shop-line bg-shop-raised shadow-shop-card transition hover:shadow-shop-pop') }}>
    <img
        src="{{ $product->sampleImageUrl() }}"
        alt="{{ $product->name }}"
        loading="lazy"
        class="aspect-square w-full bg-shop-sunken object-cover"
    >

    <div class="flex flex-1 flex-col gap-2 p-4">
        @if ($product->category)
            <p class="text-xs font-medium tracking-wide text-shop-muted">{{ $product->category->name }}</p>
        @endif

        <h3 class="text-lg font-semibold leading-6 text-shop-ink">{{ $product->name }}</h3>

        @if ($product->description)
            <p class="line-clamp-2 text-[13px] leading-[18px] text-shop-muted">{{ $product->description }}</p>
        @endif

        <div class="mt-auto flex items-center justify-between pt-2">
            <p class="text-[15px] font-semibold leading-5 text-shop-ink">${{ number_format($product->price, 2) }}</p>
            <p class="text-xs font-medium {{ $stockClasses }}">{{ $stockLabel }}</p>
        </div>

        <form method="POST" action="{{ route('cart.store', $product) }}">
            @csrf
            <button
                type="submit"
                @disabled($product->stock < 1)
                class="mt-2 w-full rounded-[10px] bg-shop-brand px-4 py-2 text-[15px] font-semibold text-shop-brand-ink transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-brand disabled:cursor-not-allowed disabled:opacity-50"
            >
                {{ __('Add to cart') }}
            </button>
        </form>
    </div>
</article>
