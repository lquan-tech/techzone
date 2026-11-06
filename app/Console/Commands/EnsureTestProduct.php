<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImageGenerator;
use Illuminate\Console\Command;

class EnsureTestProduct extends Command
{
    protected $signature = 'catalog:ensure-test-product';

    protected $description = 'Tạo/cập nhật sản phẩm test QR giá 10.000đ';

    public function handle(ProductImageGenerator $generator): int
    {
        $category = Category::firstOrCreate(
            ['slug' => 'phu-kien'],
            [
                'name' => 'Phụ kiện',
                'image' => 'images/site/categories/accessories.webp',
                'is_active' => true,
            ]
        );

        $product = Product::updateOrCreate(
            ['slug' => 'test-qr-10k'],
            [
                'category_id' => $category->id,
                'brand_id' => null,
                'name' => 'Sản phẩm test QR 10K',
                'sku' => 'TEST-QR-10K',
                'short_description' => 'Sản phẩm dùng để kiểm tra thanh toán VietQR.',
                'description' => '<p>Sản phẩm test dùng để kiểm tra luồng đặt hàng và thanh toán VietQR.</p>',
                'price' => 10000,
                'sale_price' => null,
                'stock' => 999,
                'is_active' => true,
                'is_featured' => false,
                'warranty_months' => 0,
            ]
        );

        $thumbnail = $product->thumbnail;

        if (! $thumbnail || ! file_exists(public_path($thumbnail))) {
            $generator->generate($product);
        }

        $this->info('Đã tạo sản phẩm test: '.$product->name.' - 10.000đ (/san-pham/'.$product->slug.')');

        return self::SUCCESS;
    }
}
