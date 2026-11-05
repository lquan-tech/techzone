<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ProductImageGenerator;
use Illuminate\Console\Command;

class GenerateMissingProductImages extends Command
{
    protected $signature = 'products:missing-images';

    protected $description = 'Sinh ảnh SVG cho các sản phẩm có thumbnail bị thiếu trên filesystem';

    public function handle(ProductImageGenerator $generator): int
    {
        $count = 0;

        Product::query()
            ->with(['brand', 'category'])
            ->chunkById(50, function ($products) use ($generator, &$count) {
                foreach ($products as $product) {
                    $path = parse_url((string) $product->thumbnail, PHP_URL_PATH) ?: '';
                    $relative = ltrim($path, '/');

                    if ($relative !== '' && file_exists(public_path($relative))) {
                        continue;
                    }

                    $generator->generate($product);
                    $count++;
                }
            });

        $this->info("Đã sinh ảnh cho {$count} sản phẩm bị thiếu.");

        return self::SUCCESS;
    }
}
