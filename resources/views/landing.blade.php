<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        @include('partials.head', ['title' => __('Shop everyday essentials')])
    </head>
    <body class="min-h-screen bg-shop-surface text-shop-ink antialiased">
        <header class="border-b border-shop-line">
            <div class="mx-auto flex w-full max-w-[1200px] items-center justify-between px-4 py-4">
                <a href="{{ route('home') }}" class="text-xl font-semibold tracking-tight">{{ config('app.name') }}</a>
                <nav class="flex items-center gap-3 text-[15px] font-semibold">
                    <a href="{{ route('login') }}" class="rounded-[10px] px-3 py-2 hover:underline">{{ __('Log in') }}</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-[10px] bg-shop-brand px-4 py-2 text-shop-brand-ink transition hover:opacity-90">{{ __('Sign up') }}</a>
                    @endif
                </nav>
            </div>
        </header>

        <main>
            <section class="mx-auto grid w-full max-w-[1200px] items-center gap-10 px-4 py-16 md:grid-cols-2 md:py-24">
                <div>
                    <p class="mb-3 text-sm font-semibold uppercase tracking-wide text-shop-accent">{{ __('Secure checkout · Order tracking') }}</p>
                    <h1 class="text-4xl font-semibold leading-tight tracking-tight md:text-5xl">{{ __('Everyday essentials, picked with care.') }}</h1>
                    <p class="mt-4 max-w-xl text-lg text-shop-muted">{{ __('Shop quality gear for home, work and everything in between, priced in pesos.') }}</p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('login') }}" class="rounded-[10px] bg-shop-brand px-6 py-3 text-[15px] font-semibold text-shop-brand-ink transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-brand">{{ __('Start shopping') }}</a>
                        <a href="#featured" class="rounded-[10px] border border-shop-line-strong px-6 py-3 text-[15px] font-semibold transition hover:bg-shop-sunken">{{ __('See what is new') }}</a>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3" aria-hidden="true">
                    @foreach ($featured as $product)
                        <img src="{{ $product->imageUrl() }}" alt="" class="aspect-square w-full rounded-2xl border border-shop-line bg-shop-sunken object-cover">
                    @endforeach
                </div>
            </section>

            <section class="border-y border-shop-line bg-shop-raised">
                <ul class="mx-auto grid w-full max-w-[1200px] gap-6 px-4 py-8 text-[15px] sm:grid-cols-3">
                    <li><strong class="block font-semibold">{{ __('Secure checkout') }}</strong><span class="text-shop-muted">{{ __('Payments handled by PayMongo.') }}</span></li>
                    <li><strong class="block font-semibold">{{ __('Track every order') }}</strong><span class="text-shop-muted">{{ __('Follow your order from payment to delivery.') }}</span></li>
                    <li><strong class="block font-semibold">{{ __('Priced in pesos') }}</strong><span class="text-shop-muted">{{ __('No currency surprises at checkout.') }}</span></li>
                </ul>
            </section>

            @if ($categories->isNotEmpty())
                <section class="mx-auto w-full max-w-[1200px] px-4 py-16">
                    <h2 class="mb-6 text-2xl font-semibold tracking-tight">{{ __('Shop by category') }}</h2>
                    <ul class="flex flex-wrap gap-3">
                        @foreach ($categories as $category)
                            <li>
                                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-full border border-shop-line bg-shop-raised px-4 py-2 text-[15px] font-medium transition hover:bg-shop-brand-tint">
                                    {{ $category->name }}
                                    <span class="text-xs text-shop-muted">{{ $category->products_count }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section id="featured" class="mx-auto w-full max-w-[1200px] px-4 pb-20 pt-4">
                <div class="mb-6 flex items-end justify-between">
                    <h2 class="text-2xl font-semibold tracking-tight">{{ __('New arrivals') }}</h2>
                    <a href="{{ route('login') }}" class="text-[15px] font-semibold text-shop-brand hover:underline">{{ __('View all products') }}</a>
                </div>

                <div class="grid grid-cols-2 gap-3 md:gap-6 lg:grid-cols-4">
                    @forelse ($featured as $product)
                        <article class="overflow-hidden rounded-2xl border border-shop-line bg-shop-raised shadow-shop-card">
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" class="aspect-square w-full bg-shop-sunken object-cover">
                            <div class="p-4">
                                @if ($product->category)
                                    <p class="text-xs font-medium tracking-wide text-shop-muted">{{ $product->category->name }}</p>
                                @endif
                                <h3 class="mt-1 text-lg font-semibold leading-6">{{ $product->name }}</h3>
                                <p class="mt-2 text-[15px] font-semibold">₱{{ number_format($product->price, 2) }}</p>
                            </div>
                        </article>
                    @empty
                        <p class="col-span-full text-[15px] text-shop-muted">{{ __('New products are on the way. Check back soon.') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="bg-shop-brand text-shop-brand-ink">
                <div class="mx-auto flex w-full max-w-[1200px] flex-col items-start justify-between gap-4 px-4 py-12 md:flex-row md:items-center">
                    <h2 class="text-2xl font-semibold tracking-tight">{{ __('Ready to order? Create an account in a minute.') }}</h2>
                    <a href="{{ Route::has('register') ? route('register') : route('login') }}" class="rounded-[10px] bg-shop-brand-ink px-6 py-3 text-[15px] font-semibold text-shop-brand transition hover:opacity-90">{{ __('Get started') }}</a>
                </div>
            </section>
        </main>

        <footer class="border-t border-shop-line">
            <p class="mx-auto w-full max-w-[1200px] px-4 py-6 text-sm text-shop-muted">&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}</p>
        </footer>
    </body>
</html>
