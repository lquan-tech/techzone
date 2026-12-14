<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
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
        $buyers = Order::where('status', 'completed')->whereIn('user_id', $product->approvedReviews->pluck('user_id')->filter())
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))->pluck('user_id');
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

        $selected = $product->getStorageOption($request->string('variant')->toString()) ?? $product->defaultStorageOption() ?? $product->offer(null);

        return view('product', compact('product', 'related', 'rating', 'reviewsCount', 'ratingBreakdown', 'userReview', 'selected', 'buyers'));
    }

    public function search(Request $request, ProductFilterService $filterService)
    {
        $search = $request->filled('q') && ! $request->has('page');
        $term = $filterService->searchText($request);
        $deviceType = $request->query('device_type');

        if (! $deviceType) {
            $lower = mb_strtolower($term);
            if (str_contains($lower, 'pc') || str_contains($lower, 'máy tính bàn')) {
                $deviceType = 'pc';
            } elseif (str_contains($lower, 'macbook')) {
                $deviceType = 'macbook';
            } elseif (str_contains($lower, 'laptop')) {
                $deviceType = 'laptop';
            } elseif (str_contains($lower, 'điện thoại') || str_contains($lower, 'phone') || str_contains($lower, 'iphone') || str_contains($lower, 'samsung')) {
                $deviceType = 'phone';
            } else {
                $deviceType = 'all';
            }
        }

        $query = Product::query()
            ->active()
            ->search($term)
            ->with(['brand', 'category'])
            ->withRatingStats();

        if ($request->filled('device_type')) {
            $slug = ['laptop' => 'laptop', 'phone' => 'dien-thoai', 'macbook' => 'macbook', 'pc' => 'pc-man-hinh'][$deviceType] ?? null;
            if ($slug) {
                $category = Category::active()->where('slug', $slug)->first();
                $query->whereIn('category_id', $category?->descendantIds() ?? []);
            }
        }

        $priceSlider = $filterService->priceSlider($query, $request);
        $query = $filterService->filter($query, $request, $deviceType);

        $products = $filterService->sort($query, $request->query('sort', 'newest'))->paginate(12)->withQueryString();
        if ($search) {
            $request->attributes->set('store.search_results', $products->total());
        }

        $category = null;
        $filterDefinitions = $filterService->getFilterDefinitions($deviceType);
        $activeFilterChips = $filterService->getActiveFilterChips($request, $deviceType);

        return view('catalog', compact('products', 'term', 'category', 'deviceType', 'priceSlider', 'filterDefinitions', 'activeFilterChips'));
    }
}
