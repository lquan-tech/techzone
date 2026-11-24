<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductFilterService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function show(Request $request, Category $category, ProductFilterService $filterService)
    {
        abort_unless($category->is_active, 404);

        $category->load('children', 'parent');

        $deviceType = $request->query('device_type') ?: ($category->deviceType() ?? 'laptop');

        $query = Product::query()
            ->active()
            ->whereIn('category_id', $category->descendantIds())
            ->with(['brand', 'category'])
            ->withRatingStats();

        // Áp dụng bộ lọc cấu hình, thương hiệu, khoảng giá
        $query = $filterService->filter($query, $request, $deviceType);

        $sort = $request->query('sort', 'newest');
        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) desc'),
            'bestseller' => $query->orderByDesc('sold_count'),
            'top_rated' => $query->orderByDesc('approved_reviews_avg_rating')->orderByDesc('approved_reviews_count'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();

        $brands = Brand::query()
            ->active()
            ->whereHas('products', fn ($q) => $q->whereIn('category_id', $category->descendantIds())->where('is_active', true))
            ->orderBy('name')
            ->get();

        $filterDefinitions = $filterService->getFilterDefinitions($deviceType, $category);
        $activeFilterChips = $filterService->getActiveFilterChips($request, $deviceType);

        return view('category', [
            'category' => $category,
            'products' => $products,
            'brands' => $brands,
            'deviceType' => $deviceType,
            'filterDefinitions' => $filterDefinitions,
            'activeFilterChips' => $activeFilterChips,
            'filters' => [
                'brand' => (array) $request->query('brand', []),
                'price' => $request->query('price'),
                'price_min' => $request->query('price_min'),
                'price_max' => $request->query('price_max'),
                'sort' => $sort,
            ],
        ]);
    }
}
