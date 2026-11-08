<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class LandingController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('products.index');
        }

        return view('landing', [
            'featured' => Product::with('category')->where('stock', '>', 0)->latest()->take(4)->get(),
            'categories' => Category::withCount('products')->whereHas('products')->orderBy('name')->get(),
        ]);
    }
}
