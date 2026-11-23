<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::query()
            ->with(['brand', 'category'])
            ->withCount('images')
            ->withRatingStats()
            ->orderBy('name')
            ->paginate(20);

        return view('admin.products.index', compact('products'));
    }
}
