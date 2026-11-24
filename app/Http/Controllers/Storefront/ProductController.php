<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductFilterService;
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

    public function search(Request $request, ProductFilterService $filterService)
    {
        $term = trim((string) $request->query('q'));
        $deviceType = $request->query('device_type');

        if (! $deviceType) {
            $lower = mb_strtolower($term);
            if (str_contains($lower, 'pc') || str_contains($lower, 'máy tính bàn')) {
                $deviceType = 'pc';
            } elseif (str_contains($lower, 'laptop') || str_contains($lower, 'macbook')) {
                $deviceType = 'laptop';
            } elseif (str_contains($lower, 'điện thoại') || str_contains($lower, 'phone') || str_contains($lower, 'iphone') || str_contains($lower, 'samsung')) {
                $deviceType = 'phone';
            } else {
                $deviceType = 'laptop';
            }
        }

        $query = Product::query()
            ->active()
            ->search($term)
            ->with(['brand', 'category'])
            ->withRatingStats();

        $query = $filterService->filter($query, $request, $deviceType);

        $products = $query->paginate(12)->withQueryString();

        $category = null;
        $filterDefinitions = $filterService->getFilterDefinitions($deviceType);
        $activeFilterChips = $filterService->getActiveFilterChips($request, $deviceType);

        return view('search', compact('products', 'term', 'category', 'deviceType', 'filterDefinitions', 'activeFilterChips'));
    }
}
