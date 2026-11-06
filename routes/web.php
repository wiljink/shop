<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])
    ->group(function () {
        Route::view('dashboard', 'dashboard')->name('dashboard');
        Route::get('/products', [ProductController::class, 'index'])
            ->name('products.index');
        Route::get('/cart', [CartController::class, 'index'])
            ->name('cart.index');
        Route::post('/cart/{product}', [CartController::class, 'store'])
            ->name('cart.store');
        Route::patch('/cart/{product}', [CartController::class, 'update'])
            ->name('cart.update');
        Route::delete('/cart/{product}', [CartController::class, 'destroy'])
            ->name('cart.destroy');
    });

require __DIR__.'/settings.php';
