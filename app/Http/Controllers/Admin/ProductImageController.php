<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageStorage;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function __construct(private readonly ProductImageStorage $storage) {}

    public function edit(Product $product)
    {
        $product->load(['brand', 'images']);

        return view('admin.products.images', compact('product'));
    }

    public function store(Request $request, Product $product)
    {
        $request->validate([
            'images' => ['required', 'array', 'max:10'],
            // Laravel's "image" rule omits AVIF. Check detected MIME, then decode with GD in storage.
            'images.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:4096'],
        ], [
            'images.required' => 'Chọn ít nhất một ảnh.',
            'images.*.file' => 'File tải lên không hợp lệ.',
            'images.*.mimes' => 'Chỉ nhận JPG, PNG, WebP hoặc AVIF.',
            'images.*.max' => 'Mỗi ảnh tối đa 4MB.',
        ]);

        $count = 0;
        foreach ($request->file('images', []) as $file) {
            $this->storage->storeUploadedFile($file, $product);
            if ($count === 0) {
                $this->storage->removePlaceholders($product);
            }
            $count++;
        }

        return back()->with('status', "Đã tải lên {$count} ảnh cho sản phẩm.");
    }

    public function destroy(Product $product, ProductImage $image)
    {
        abort_unless($image->product_id === $product->id, 404);

        $image->delete();

        if ($product->thumbnail === $image->path) {
            $next = $product->images()->first();
            $product->forceFill(['thumbnail' => $next?->path])->save();
        }
        if (str_starts_with($image->path, ProductImageStorage::UPLOADS.'/')
            && ! ProductImage::where('path', $image->path)->exists() && ! Product::where('thumbnail', $image->path)->exists()) {
            $this->storage->delete($image->path);
        }

        return back()->with('status', 'Đã xoá ảnh.');
    }
}
