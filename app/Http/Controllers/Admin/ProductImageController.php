<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageStorage;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function __construct(private readonly ProductImageStorage $storage)
    {
    }

    public function edit(Product $product)
    {
        $product->load(['brand', 'images']);

        return view('admin.products.images', compact('product'));
    }

    public function store(Request $request, Product $product)
    {
        $request->validate([
            'images' => ['required', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,avif', 'max:4096'],
        ], [
            'images.required' => 'Chọn ít nhất một ảnh.',
            'images.*.image' => 'File tải lên phải là ảnh.',
            'images.*.mimes' => 'Chỉ nhận JPG, PNG, WebP hoặc AVIF.',
            'images.*.max' => 'Mỗi ảnh tối đa 4MB.',
        ]);

        $this->storage->removePlaceholders($product);

        $count = 0;
        foreach ($request->file('images', []) as $file) {
            $this->storage->storeUploadedFile($file, $product);
            $count++;
        }

        return back()->with('status', "Đã tải lên {$count} ảnh cho sản phẩm.");
    }

    public function destroy(Product $product, ProductImage $image)
    {
        abort_unless($image->product_id === $product->id, 404);

        $this->storage->delete($image->path);
        $image->delete();

        if ($product->thumbnail === $image->path) {
            $next = $product->images()->first();
            $product->forceFill(['thumbnail' => $next?->path])->save();
        }

        return back()->with('status', 'Đã xoá ảnh.');
    }
}
