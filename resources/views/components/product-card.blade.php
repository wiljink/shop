@props(['product'])

<article {{ $attributes->class('group flex flex-col overflow-hidden rounded-2xl border border-shop-line bg-shop-raised shadow-shop-card transition hover:shadow-shop-pop') }}>
    <a href="{{ route('products.show', $product) }}" aria-label="{{ $product->name }}" tabindex="-1">
        <img
            src="{{ $product->sampleImageUrl() }}"
            alt="{{ $product->name }}"
            loading="lazy"
            class="aspect-square w-full bg-shop-sunken object-cover"
        >
    </a>

    <div class="flex flex-1 flex-col gap-2 p-4">
        @if ($product->category)
            <p class="text-xs font-medium tracking-wide text-shop-muted">{{ $product->category->name }}</p>
        @endif

        <h3 class="text-lg font-semibold leading-6 text-shop-ink">
            <a href="{{ route('products.show', $product) }}" class="hover:underline">{{ $product->name }}</a>
        </h3>

        @if ($product->description)
            <p class="line-clamp-2 text-[13px] leading-[18px] text-shop-muted">{{ $product->description }}</p>
        @endif

        <div class="mt-auto flex items-center justify-between pt-2">
            <p class="text-[15px] font-semibold leading-5 text-shop-ink">₱{{ number_format($product->price, 2) }}</p>
            <p class="text-xs font-medium {{ $product->stockClasses() }}">{{ $product->stockLabel() }}</p>
        </div>

        <form method="POST" action="{{ route('cart.store', $product) }}">
            @csrf
            <button
                type="submit"
                @disabled($product->isOutOfStock())
                class="mt-2 w-full rounded-[10px] bg-shop-brand px-4 py-2 text-[15px] font-semibold text-shop-brand-ink transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-brand disabled:cursor-not-allowed disabled:opacity-50"
            >
                {{ __('Add to cart') }}
            </button>
        </form>
    </div>
</article>
