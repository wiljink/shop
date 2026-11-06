<x-layouts::app :title="__('Products')">
    <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
        <div class="mb-8 flex items-center justify-between">
            <h1 class="text-[32px] font-semibold leading-[38px] tracking-tight text-shop-ink">{{ __('Products') }}</h1>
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

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-6 xl:grid-cols-4">
            @forelse ($products as $product)
                <x-product-card :product="$product" />
            @empty
                <p class="col-span-full text-[15px] text-shop-muted">{{ __('No products yet. Check back soon.') }}</p>
            @endforelse
        </div>
    </div>
</x-layouts::app>
