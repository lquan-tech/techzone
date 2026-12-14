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

        $deviceType = $category->deviceType() ?? 'all';
        $ids = $category->descendantIds();

        $query = Product::query()
            ->active()
            ->whereIn('category_id', $ids)
            ->with(['brand', 'category'])
            ->withRatingStats();

        $priceSlider = $filterService->priceSlider($query, $request);
        $query = $filterService->filter($query, $request, $deviceType);

        $sort = $request->query('sort', 'newest');
        $filterService->sort($query, $sort);

        $products = $query->paginate(12)->withQueryString();

        $brands = Brand::query()
            ->active()
            ->whereHas('products', fn ($q) => $q->whereIn('category_id', $ids)->where('is_active', true))
            ->orderBy('name')
            ->get();

        $filterDefinitions = $filterService->getFilterDefinitions($deviceType, $category);
        $activeFilterChips = $filterService->getActiveFilterChips($request, $deviceType);

        return view('catalog', [
            'category' => $category,
            'products' => $products,
            'brands' => $brands,
            'deviceType' => $deviceType,
            'filterDefinitions' => $filterDefinitions,
            'priceSlider' => $priceSlider,
            'activeFilterChips' => $activeFilterChips,
        ]);
    }
}
