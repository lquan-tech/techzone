<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function suggestions(Request $request)
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json(['suggestions' => []]);
        }

        $products = Product::query()
            ->active()
            ->search($term)
            ->with('brand')
            ->take(8)
            ->get();

        return response()->json([
            'suggestions' => $products->map(fn (Product $product) => [
                'name' => $product->name,
                'url' => route('product.show', $product),
                'price' => number_format($product->final_price, 0, ',', '.').'₫',
                'thumbnail' => $product->thumbnail ? asset($product->thumbnail) : null,
            ])->values(),
        ]);
    }
}
