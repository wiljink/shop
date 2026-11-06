<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-shop-surface antialiased">
        <div class="relative grid min-h-dvh items-center justify-center px-6 py-10 lg:max-w-none lg:grid-cols-2 lg:p-0">
            <div class="relative hidden h-full flex-col justify-between bg-shop-brand p-12 text-shop-brand-ink lg:flex">
                <a href="{{ route('home') }}" class="text-2xl font-semibold tracking-tight" wire:navigate>
                    {{ config('app.name', 'Shop') }}
                </a>

                <div class="grid max-w-md grid-cols-3 gap-3" aria-hidden="true">
                    @foreach (['tshirt', 'sneaker', 'headphones', 'mug', 'watch', 'plant'] as $image)
                        <img src="{{ asset("images/{$image}.svg") }}" alt="" class="aspect-square rounded-2xl object-cover">
                    @endforeach
                </div>

                <div class="max-w-md space-y-4">
                    <p class="text-4xl font-semibold leading-tight tracking-tight">{{ __('Everything you need, in one place.') }}</p>
                    <ul class="space-y-2 text-[15px]">
                        <li>{{ __('Keep your cart ready for next time') }}</li>
                        <li>{{ __('Check out faster') }}</li>
                        <li>{{ __('Follow your orders from start to finish') }}</li>
                    </ul>
                </div>
            </div>

            <div class="w-full lg:p-8">
                <div class="mx-auto flex w-full max-w-sm flex-col justify-center space-y-6">
                    <a href="{{ route('home') }}" class="text-center text-2xl font-semibold tracking-tight text-shop-ink lg:hidden" wire:navigate>
                        {{ config('app.name', 'Shop') }}
                    </a>
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
