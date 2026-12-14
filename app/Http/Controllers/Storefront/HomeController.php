<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function __invoke()
    {
        $categories = Category::query()
            ->active()
            ->roots()
            ->with('children.children')
            ->orderBy('sort_order')
            ->get();

        $counts = Product::active()->selectRaw('category_id, count(*) as amount')
            ->groupBy('category_id')->pluck('amount', 'category_id');
        foreach ($categories as $category) {
            $category->products_count = $counts->only($category->descendantIds())->sum();
        }
        $productTotal = $counts->sum();

        $featured = Product::query()
            ->active()
            ->featured()
            ->with(['brand', 'category'])
            ->withRatingStats()
            ->latest()
            ->take(8)
            ->get();

        $newest = Product::query()
            ->active()
            ->whereNotIn('id', $featured->pluck('id'))
            ->with(['brand', 'category'])
            ->withRatingStats()
            ->latest()
            ->take(8)
            ->get();

        $heroProduct = Product::query()
            ->active()
            ->where('slug', 'macbook-air-13-m3-2024')
            ->with('brand')
            ->first()
            ?? $featured->first();

        $brands = Brand::query()
            ->active()
            ->whereNotNull('logo')
            ->orderBy('name')
            ->get();

        return view('home', compact('categories', 'featured', 'newest', 'heroProduct', 'brands', 'productTotal'));
    }
}
