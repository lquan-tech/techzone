<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ProductImageStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class ImportProductImages extends Command
{
    protected $signature = 'products:import-images
                            {path : Thư mục chứa ảnh (đặt tên file theo slug sản phẩm)}
                            {--replace : Xoá toàn bộ ảnh cũ, kể cả ảnh thật, trước khi nhập}';

    protected $description = 'Nhập ảnh sản phẩm thật từ một thư mục trên máy';

    public function handle(ProductImageStorage $storage): int
    {
        $path = $this->argument('path');

        if (! is_dir($path)) {
            $this->error("Không tìm thấy thư mục: {$path}");

            return self::FAILURE;
        }

        $products = Product::query()
            ->with('images')
            ->orderByRaw('LENGTH(slug) DESC')
            ->get();

        $files = collect(File::allFiles($path))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'avif'], true));

        if ($files->isEmpty()) {
            $this->warn('Thư mục không có ảnh JPG/PNG/WebP/AVIF nào.');

            return self::FAILURE;
        }

        $matched = [];
        $skipped = [];

        foreach ($files as $file) {
            $base = Str::slug(pathinfo($file->getFilename(), PATHINFO_FILENAME));

            $product = $products->first(function (Product $candidate) use ($base) {
                return $base === $candidate->slug || str_starts_with($base, $candidate->slug.'-');
            });

            if (! $product) {
                $skipped[] = $file->getFilename();

                continue;
            }

            $matched[$product->id]['product'] = $product;
            $matched[$product->id]['files'][] = $file->getPathname();
        }

        if ($skipped !== []) {
            $this->warn('Bỏ qua '.count($skipped).' file không khớp slug:');
            foreach (array_slice($skipped, 0, 10) as $name) {
                $this->line('  - '.$name);
            }
            if (count($skipped) > 10) {
                $this->line('  ... và '.(count($skipped) - 10).' file khác');
            }
        }

        if ($matched === []) {
            $this->error('Không có file nào khớp với slug sản phẩm. Ví dụ tên file đúng: macbook-air-13-m3-2024.jpg');

            return self::FAILURE;
        }

        $imported = 0;

        foreach ($matched as $entry) {
            /** @var Product $product */
            $product = $entry['product'];

            $this->option('replace')
                ? $storage->removeAll($product)
                : $storage->removePlaceholders($product);

            sort($entry['files']);

            foreach ($entry['files'] as $file) {
                try {
                    $storage->importFile($file, $product);
                    $imported++;
                } catch (Throwable $e) {
                    $this->warn("Lỗi với {$file}: {$e->getMessage()}");
                }
            }

            $this->line("✓ {$product->slug} — ".count($entry['files']).' ảnh');
        }

        $this->info("Đã nhập {$imported} ảnh cho ".count($matched).' sản phẩm.');

        return self::SUCCESS;
    }
}
