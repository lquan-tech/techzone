<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ProductImageStorage;
use App\Services\RemoteImageFetcher;
use Illuminate\Console\Command;
use Throwable;

class ImportProductImageUrls extends Command
{
    protected $signature = 'products:import-urls
                            {file : File CSV gồm 2 cột: slug,url}
                            {--replace : Xoá toàn bộ ảnh cũ trước khi nhập}';

    protected $description = 'Nhập ảnh sản phẩm từ danh sách URL (nguồn bạn có quyền sử dụng)';

    public function handle(ProductImageStorage $storage, RemoteImageFetcher $fetcher): int
    {
        $file = $this->argument('file');

        if (! is_file($file)) {
            $this->error("Không tìm thấy file CSV: {$file}");

            return self::FAILURE;
        }

        $handle = fopen($file, 'rb');

        if ($handle === false) {
            $this->error('Không mở được file CSV.');

            return self::FAILURE;
        }

        $rows = [];
        $line = 0;

        while (($cells = fgetcsv($handle)) !== false) {
            $line++;

            if ($cells === [null] || count($cells) < 2) {
                continue;
            }

            $slug = trim((string) $cells[0]);
            $url = trim((string) $cells[1]);

            if ($line === 1 && strtolower($slug) === 'slug') {
                continue;
            }

            if ($slug === '' || $url === '') {
                continue;
            }

            $rows[$slug][] = $url;
        }

        fclose($handle);

        if ($rows === []) {
            $this->warn('CSV không có dòng hợp lệ. Định dạng: slug,url');

            return self::FAILURE;
        }

        $imported = 0;
        $failed = 0;

        foreach ($rows as $slug => $urls) {
            $product = Product::query()->with('images')->where('slug', $slug)->first();

            if (! $product) {
                $this->warn("Bỏ qua: không có sản phẩm với slug \"{$slug}\"");
                $failed += count($urls);

                continue;
            }

            $this->option('replace')
                ? $storage->removeAll($product)
                : $storage->removePlaceholders($product);

            foreach ($urls as $url) {
                try {
                    $downloaded = $fetcher->fetch($url);
                    $storage->importFile($downloaded['path'], $product);
                    @unlink($downloaded['path']);
                    $imported++;
                    $this->line("✓ {$slug} ← {$url}");
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn("✗ {$slug} ← {$url}: {$e->getMessage()}");
                }
            }
        }

        $this->info("Hoàn tất: {$imported} ảnh nhập thành công, {$failed} lỗi.");

        return $imported > 0 ? self::SUCCESS : self::FAILURE;
    }
}
