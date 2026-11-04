<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;

class HomeController extends Controller
{
    public function __invoke()
    {
        $categories = Category::query()
            ->active()
            ->roots()
            ->with(['children' => fn ($query) => $query->withCount('products')])
            ->withCount('products')
            ->orderBy('sort_order')
            ->get();

        $featured = Product::query()
            ->active()
            ->featured()
            ->with(['brand', 'category'])
            ->latest()
            ->take(8)
            ->get();

        $newest = Product::query()
            ->active()
            ->whereNotIn('id', $featured->pluck('id'))
            ->with(['brand', 'category'])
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

        $posts = Post::query()->published()->latest('published_at')->take(3)->get();

        return view('home', compact('categories', 'featured', 'newest', 'posts', 'heroProduct', 'brands'));
    }
}
