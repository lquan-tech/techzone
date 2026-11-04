<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ProductImageGenerator;
use Illuminate\Console\Command;

class GenerateProductImages extends Command
{
    protected $signature = 'products:images {--slug= : Chỉ sinh ảnh cho một sản phẩm}';

    protected $description = 'Sinh ảnh nhận diện SVG cho toàn bộ sản phẩm';

    public function handle(ProductImageGenerator $generator): int
    {
        $query = Product::query()->with(['brand', 'category']);

        if ($slug = $this->option('slug')) {
            $query->where('slug', $slug);
        }

        $count = 0;

        $query->chunk(50, function ($products) use ($generator, &$count) {
            foreach ($products as $product) {
                $generator->generate($product);
                $count++;
            }
        });

        $this->info("Đã sinh ảnh cho {$count} sản phẩm.");

        return self::SUCCESS;
    }
}
