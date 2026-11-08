<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\PayMongo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CheckoutController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        /** @var array<int, int> $cart */
        $cart = $request->session()->get('cart', []);

        if ($cart === []) {
            return redirect()->route('cart.index');
        }

        $lines = Product::whereIn('id', array_keys($cart))->get()
            ->map(fn (Product $product): array => [
                'product' => $product,
                'quantity' => $cart[$product->id],
                'total' => $product->price * $cart[$product->id],
            ]);

        return view('checkout.show', [
            'lines' => $lines,
            'total' => $lines->sum('total'),
        ]);
    }

    public function store(Request $request, PayMongo $payMongo): RedirectResponse
    {
        if ($request->user()->is_employee) {
            return redirect()->route('cart.index')
                ->with('cart-error', __('Employee accounts cannot place orders.'));
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var array<int, int> $cart */
        $cart = $request->session()->get('cart', []);

        if ($cart === []) {
            return redirect()->route('cart.index');
        }

        $order = DB::transaction(function () use ($request, $cart, $validated): Order|string {
            $products = Product::whereIn('id', array_keys($cart))->lockForUpdate()->get();

            if ($products->count() !== count($cart)) {
                return __('Some items in your cart are no longer available.');
            }

            foreach ($products as $product) {
                if ($cart[$product->id] > $product->stock) {
                    return __('Sorry, only :count of :name available.', [
                        'count' => $product->stock,
                        'name' => $product->name,
                    ]);
                }
            }

            $order = Order::create([
                'user_id' => $request->user()->id,
                'number' => Order::generateNumber(),
                'status' => OrderStatus::Pending,
                'notes' => $validated['notes'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($products as $product) {
                $quantity = $cart[$product->id];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'line_total' => number_format(((int) round($product->price * 100) * $quantity) / 100, 2, '.', ''),
                ]);

                $product->decrement('stock', $quantity);
            }

            $order->recalculateTotals();

            return $order;
        });

        if (is_string($order)) {
            return redirect()->route('cart.index')->with('cart-error', $order);
        }

        $request->session()->forget('cart');

        try {
            return redirect()->away($payMongo->startPayment($order));
        } catch (RuntimeException $e) {
            report($e);

            return redirect()->route('orders.show', $order)
                ->with('order-status', __('Your order has been placed.'))
                ->with('order-error', __('We could not start the payment. You can try again below.'));
        }
    }
}
