<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load(['brand', 'category', 'approvedReviews', 'images']);

        $related = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with('brand')
            ->inRandomOrder()
            ->take(4)
            ->get();

        $rating = round((float) $product->approvedReviews->avg('rating'), 1);

        return view('product', compact('product', 'related', 'rating'));
    }

    public function search(Request $request)
    {
        $term = trim((string) $request->query('q'));

        $products = Product::query()
            ->active()
            ->search($term)
            ->with(['brand', 'category'])
            ->paginate(12)
            ->withQueryString();

        $category = null;

        return view('search', compact('products', 'term', 'category'));
    }
}
