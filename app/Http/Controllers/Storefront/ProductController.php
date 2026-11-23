<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load(['brand', 'category', 'approvedReviews', 'images']);

        $related = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with('brand')
            ->withRatingStats()
            ->inRandomOrder()
            ->take(4)
            ->get();

        $reviewsCount = $product->approvedReviews->count();
        $rating = $reviewsCount > 0 ? round((float) $product->approvedReviews->avg('rating'), 1) : 0.0;

        $ratingBreakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $starCount = $product->approvedReviews->where('rating', $star)->count();
            $ratingBreakdown[$star] = [
                'count' => $starCount,
                'percent' => $reviewsCount > 0 ? (int) round(($starCount / $reviewsCount) * 100) : 0,
            ];
        }

        $userReview = $request->user()
            ? $product->reviews()->where('user_id', $request->user()->id)->first()
            : null;

        return view('product', compact('product', 'related', 'rating', 'reviewsCount', 'ratingBreakdown', 'userReview'));
    }

    public function search(Request $request)
    {
        $term = trim((string) $request->query('q'));

        $products = Product::query()
            ->active()
            ->search($term)
            ->with(['brand', 'category'])
            ->withRatingStats()
            ->paginate(12)
            ->withQueryString();

        $category = null;

        return view('search', compact('products', 'term', 'category'));
    }
}
