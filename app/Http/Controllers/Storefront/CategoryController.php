<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function show(Request $request, Category $category)
    {
        abort_unless($category->is_active, 404);

        $category->load('children');

        $query = Product::query()
            ->active()
            ->whereIn('category_id', $category->descendantIds())
            ->with(['brand', 'category'])
            ->withRatingStats();

        if ($brands = array_filter((array) $request->query('brand', []))) {
            $query->whereHas('brand', fn ($q) => $q->whereIn('slug', $brands));
        }

        if ($range = $request->query('price')) {
            [$min, $max] = array_pad(explode('-', $range, 2), 2, null);
            $priceExpression = 'COALESCE(NULLIF(sale_price, 0), price)';

            if (is_numeric($min)) {
                $query->whereRaw("$priceExpression >= ?", [(float) $min]);
            }

            if (is_numeric($max)) {
                $query->whereRaw("$priceExpression <= ?", [(float) $max]);
            }
        }

        $sort = $request->query('sort', 'newest');
        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) desc'),
            'bestseller' => $query->orderByDesc('sold_count'),
            'top_rated' => $query->orderByDesc('approved_reviews_avg_rating')->orderByDesc('approved_reviews_count'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();

        $brands = \App\Models\Brand::query()
            ->active()
            ->whereHas('products', fn ($q) => $q->whereIn('category_id', $category->descendantIds())->where('is_active', true))
            ->orderBy('name')
            ->get();

        return view('category', [
            'category' => $category,
            'products' => $products,
            'brands' => $brands,
            'filters' => [
                'brand' => (array) $request->query('brand', []),
                'price' => $request->query('price'),
                'sort' => $sort,
            ],
        ]);
    }
}
