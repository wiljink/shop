<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        /** @var array<int, int> $cart */
        $cart = $request->session()->get('cart', []);

        $products = Product::whereIn('id', array_keys($cart))->get();

        $lines = $products->map(fn (Product $product): array => [
            'product' => $product,
            'quantity' => $cart[$product->id],
            'total' => $product->price * $cart[$product->id],
        ]);

        return view('cart.index', [
            'lines' => $lines,
            'total' => $lines->sum('total'),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        if ($product->isOutOfStock()) {
            return back()->with('cart-error', __(':name is out of stock.', ['name' => $product->name]));
        }

        $cart = $request->session()->get('cart', []);
        $quantity = ($cart[$product->id] ?? 0) + 1;

        if ($quantity > $product->stock) {
            return back()->with('cart-error', __('Sorry, only :count of :name available.', [
                'count' => $product->stock,
                'name' => $product->name,
            ]));
        }

        $cart[$product->id] = $quantity;
        $request->session()->put('cart', $cart);

        return back()->with('cart-status', __(':name added to your cart.', ['name' => $product->name]));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);

        if (! isset($cart[$product->id])) {
            return back();
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.max($product->stock, 1)],
        ]);

        $cart[$product->id] = (int) $validated['quantity'];
        $request->session()->put('cart', $cart);

        return back()->with('cart-status', __('Quantity updated.'));
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $request->session()->forget('cart.'.$product->id);

        return back()->with('cart-status', __(':name removed from your cart.', ['name' => $product->name]));
    }
}
