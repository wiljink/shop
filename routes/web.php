<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PayMongoWebhookController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::redirect('/shop', '/products');

Route::get('/dashboard', function () {
    $user = auth()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    $team = $user->currentTeam ?? $user->personalTeam();

    return redirect()->route('dashboard', ['current_team' => $team->slug]);
});

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

Route::post('/webhooks/paymongo', PayMongoWebhookController::class)
    ->name('webhooks.paymongo');

Route::middleware(['auth', 'verified'])
    ->group(function () {
        Route::get('/products', [ProductController::class, 'index'])
            ->name('products.index');
        Route::get('/products/{product}', [ProductController::class, 'show'])
            ->name('products.show');
        Route::get('/cart', [CartController::class, 'index'])
            ->name('cart.index');
        Route::post('/cart/{product}', [CartController::class, 'store'])
            ->name('cart.store');
        Route::patch('/cart/{product}', [CartController::class, 'update'])
            ->name('cart.update');
        Route::delete('/cart/{product}', [CartController::class, 'destroy'])
            ->name('cart.destroy');
        Route::get('/checkout', [CheckoutController::class, 'show'])
            ->name('checkout.show');
        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->name('checkout.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->name('orders.show');
        Route::get('/orders/{order}/confirmation', [OrderController::class, 'confirmation'])
            ->name('orders.confirmation');
        Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])
            ->name('orders.pay');
    });

require __DIR__.'/settings.php';
