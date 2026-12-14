<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductFilterService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function suggestions(Request $request, ProductFilterService $filters)
    {
        $term = $request->string('q')->trim()->toString();

        if (mb_strlen($term) < 2) {
            return response()->json(['suggestions' => []]);
        }

        $text = $filters->searchText($request);
        $products = $filters->filter(Product::query()->active()->search($text), $request)
            ->orderByDesc('stock')
            ->take(8)
            ->get();

        return response()->json([
            'suggestions' => $products->map(function (Product $product) use ($request) {
                $storage = $request->query('storage', []);
                $variant = $storage ? $product->listedOption((array) $storage) : null;

                return [
                    'name' => trim($product->name.' '.($variant['storage'] ?? '')),
                    'url' => route('product.show', ['product' => $product, 'variant' => $variant['storage'] ?? null]),
                    'price' => number_format($product->listing_price, 0, ',', '.').'₫',
                    'thumbnail' => $product->thumbnail ? asset($product->thumbnail) : null,
                ];
            })->values(),
        ]);
    }
}
