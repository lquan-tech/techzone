<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Console\Command;

class RestoreCatalogImages extends Command
{
    protected $signature = 'catalog:restore-images';

    protected $description = 'Khôi phục toàn bộ ảnh thật (real WebP) từ catalog.sql và public/images cho tất cả sản phẩm';

    /** @var array<string, string> */
    private const CUSTOM_THUMBNAIL_MAP = [
        // MacBook series
        'macbook-air-13-m2-2022' => 'images/products/real/macbook-air-13-m3-2024-xoopyka7.webp',
        'macbook-air-13-m3-16gb-512gb' => 'images/products/real/macbook-air-13-m3-2024-xoopyka7.webp',
        'macbook-air-15-m3-16gb-512gb' => 'images/catalog/macbook-air-m2-15inch-8gb-256gb-open-box.webp',
        'macbook-pro-14-m4-pro-24gb-512gb' => 'images/products/real/macbook-pro-14-m4-2024-gufmrgfg.webp',
        'macbook-pro-16-m4-pro-24gb-512gb' => 'images/products/real/macbook-pro-14-m4-2024-gufmrgfg.webp',
        'macbook-pro-16-m4-max-36gb-1tb' => 'images/products/real/macbook-pro-14-m4-2024-gufmrgfg.webp',

        // PC series
        'pc-star-gaming-core-i5-13400f-rtx-4060' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',
        'pc-star-ultra-gaming-core-i7-14700f-rtx-4070' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',
        'pc-asus-rog-strix-core-i9-14900k-rtx-4080' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',
        'pc-gigabyte-aorus-ryzen-7-7800x3d-rtx-4070' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',
        'pc-van-phong-asrock-core-i3-12100' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',
        'pc-ai-deeplearning-amd-threadripper-7960x-rtx-4090' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',
        'pc-mini-asus-nuc-14-pro-core-ultra-5' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',

        // Laptops khác
        'dell-gaming-g15-5530-i7-13650hx-32gb' => 'images/products/real/dell-inspiron-14-5440-i5-1334u-jcdlcig2.webp',
        'lenovo-thinkpad-e14-gen-6-core-ultra-5' => 'images/products/real/lenovo-ideapad-slim-5-14-7rnl8wyd.webp',

        // iPhone X -> iPhone 18 & Duo
        'iphone-x' => 'images/catalog/iphone-11-64gb.webp',
        'iphone-xr' => 'images/catalog/iphone-11-64gb.webp',
        'iphone-xs' => 'images/catalog/iphone-11-pro-64gb.webp',
        'iphone-xs-max' => 'images/catalog/iphone-11-pro-max-64gb.webp',
        'iphone-11' => 'images/catalog/iphone-11-64gb.webp',
        'iphone-11-pro' => 'images/catalog/iphone-11-pro-64gb.webp',
        'iphone-11-pro-max' => 'images/catalog/iphone-11-pro-max-64gb.webp',
        'iphone-se-2022' => 'images/catalog/iphone-11-64gb.webp',
        'iphone-12-mini' => 'images/catalog/iphone-12-64gb.webp',
        'iphone-12' => 'images/catalog/iphone-12-64gb.webp',
        'iphone-12-pro' => 'images/catalog/iphone-12-pro-64gb.webp',
        'iphone-12-pro-max' => 'images/catalog/iphone-12-pro-max-64gb.webp',
        'iphone-13-mini' => 'images/catalog/iphone-12-64gb.webp',
        'iphone-13' => 'images/catalog/iphone-14-64gb.webp',
        'iphone-13-pro' => 'images/catalog/iphone-14-pro-64gb.webp',
        'iphone-13-pro-max' => 'images/catalog/iphone-14-pro-max-64gb.webp',
        'iphone-14' => 'images/catalog/iphone-14-64gb.webp',
        'iphone-14-plus' => 'images/catalog/iphone-14-64gb.webp',
        'iphone-14-pro' => 'images/catalog/iphone-14-pro-64gb.webp',
        'iphone-14-pro-max' => 'images/catalog/iphone-14-pro-max-64gb.webp',
        'iphone-15' => 'images/catalog/iphone-15-64gb.webp',
        'iphone-15-plus' => 'images/catalog/iphone-15-64gb.webp',
        'iphone-15-pro' => 'images/catalog/iphone-15-pro-likenew-64gb.webp',
        'iphone-15-pro-max' => 'images/catalog/iphone-15-pro-max-64gb.webp',
        'iphone-16' => 'images/products/real/iphone-16-128gb-eemj29tf.webp',
        'iphone-16-plus' => 'images/catalog/iphone-16-64gb.webp',
        'iphone-16-pro' => 'images/catalog/iphone-16-pro-64gb.webp',
        'iphone-16-pro-max' => 'images/products/real/iphone-16-pro-max-256gb-5pxasycy.webp',
        'iphone-17' => 'images/catalog/iphone-17-64gb.webp',
        'iphone-17-air' => 'images/catalog/iphone-air-64gb.webp',
        'iphone-17-pro' => 'images/catalog/iphone-17-pro-64gb.webp',
        'iphone-17-pro-max' => 'images/catalog/iphone-17-pro-max-64gb.webp',
        'iphone-18' => 'images/catalog/iphone-17-64gb.webp',
        'iphone-18-plus' => 'images/catalog/iphone-17-64gb.webp',
        'iphone-18-pro' => 'images/catalog/iphone-17-pro-64gb.webp',
        'iphone-18-pro-max' => 'images/catalog/iphone-17-pro-max-64gb.webp',
        'iphone-duo' => 'images/catalog/iphone-air-64gb.webp',
        'iphone-duo-pro' => 'images/catalog/iphone-air-64gb.webp',

        // Android core
        'samsung-galaxy-s24-ultra' => 'images/catalog/iphone-16-pro-max-64gb.webp',
        'samsung-galaxy-a55-5g' => 'images/catalog/iphone-16-64gb.webp',
        'xiaomi-14' => 'images/catalog/iphone-16-pro-64gb.webp',
        'oppo-reno-12-5g' => 'images/catalog/iphone-16-64gb.webp',
    ];

    public function handle(): int
    {
        $sqlPath = database_path('dumps/catalog.sql');
        if (! is_file($sqlPath)) {
            $this->error('Không tìm thấy database/dumps/catalog.sql');

            return self::FAILURE;
        }

        $restoredFromSql = $this->restoreFromSqlDump((string) file_get_contents($sqlPath));
        $this->info("1. Đã phục hồi dữ liệu catalog.sql cho {$restoredFromSql} sản phẩm.");

        $this->restoreRealStudioImages();
        $this->applyCustomFallbackMappings();
        $this->replaceRemainingSvgThumbnails();
        $this->rebalanceFeaturedProducts();

        $this->info('Hoàn tất phục hồi ảnh thật và cân bằng sản phẩm trang chủ!');

        return self::SUCCESS;
    }

    private function restoreFromSqlDump(string $sqlContent): int
    {
        $catalogProducts = [];
        $idToSlug = [];

        $prodPos = strpos($sqlContent, 'INSERT INTO `products`');
        if ($prodPos !== false) {
            $imgPos = strpos($sqlContent, 'INSERT INTO `product_images`', $prodPos);
            $prodSql = substr($sqlContent, $prodPos, $imgPos ? $imgPos - $prodPos : strlen($sqlContent));

            preg_match_all(
                "/\\((\\d+),\\s*(\\d+),\\s*(\\d+),\\s*'([^']+)',\\s*'([^']+)',\\s*'([^']*)',\\s*'([^']*)',\\s*'([^']*)',\\s*([\\d\\.]+),\\s*([\\d\\.]+|NULL),\\s*(\\d+),\\s*'([^']+)',\\s*'([^']*)',\\s*(\\d+),\\s*(\\d+),\\s*(\\d+),\\s*(\\d+),/u",
                $prodSql,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $m) {
                $id = (int) $m[1];
                $slug = $m[5];
                $idToSlug[$id] = $slug;
                $catalogProducts[$slug] = [
                    'thumbnail' => $m[12],
                    'is_featured' => (int) $m[17],
                ];
            }
        }

        $catalogGallery = [];
        $imgPos = strpos($sqlContent, 'INSERT INTO `product_images`');
        if ($imgPos !== false) {
            $endPos = strpos($sqlContent, ";\n", $imgPos);
            $imgSql = substr($sqlContent, $imgPos, $endPos ? $endPos - $imgPos : strlen($sqlContent));
            preg_match_all("/\\((\\d+),\\s*(\\d+),\\s*'([^']+)',\\s*(\\d+)/u", $imgSql, $imgMatches, PREG_SET_ORDER);

            foreach ($imgMatches as $im) {
                $slug = $idToSlug[(int) $im[2]] ?? null;
                if ($slug) {
                    $catalogGallery[$slug][] = ['path' => $im[3], 'sort_order' => (int) $im[4]];
                }
            }
        }

        $restored = 0;
        foreach ($catalogProducts as $slug => $info) {
            $product = Product::where('slug', $slug)->first();
            if (! $product) {
                continue;
            }

            if ($info['thumbnail'] && is_file(public_path($info['thumbnail']))) {
                $product->thumbnail = $info['thumbnail'];
                $product->is_featured = $info['is_featured'];
                $product->save();
                $restored++;
            }

            if (! empty($catalogGallery[$slug])) {
                $this->deleteSvgGalleryImages($product->id);
                foreach ($catalogGallery[$slug] as $gItem) {
                    if (is_file(public_path($gItem['path']))) {
                        ProductImage::updateOrCreate(
                            ['product_id' => $product->id, 'path' => $gItem['path']],
                            ['sort_order' => $gItem['sort_order']]
                        );
                    }
                }
            }
        }

        return $restored;
    }

    private function restoreRealStudioImages(): void
    {
        $realDir = public_path('images/products/real');
        if (! is_dir($realDir)) {
            return;
        }

        $realGroups = [];
        foreach (scandir($realDir) ?: [] as $file) {
            if (str_ends_with($file, '.webp')) {
                $prefix = preg_replace('/-[a-z0-9]{8}\.webp$/', '', $file);
                $realGroups[$prefix][] = 'images/products/real/'.$file;
            }
        }

        foreach ($realGroups as $prefix => $imgPaths) {
            $targets = match ($prefix) {
                'iphone-16-128gb' => ['iphone-16', 'iphone-16-128gb'],
                'iphone-16-pro-max-256gb' => ['iphone-16-pro-max', 'iphone-16-pro-max-256gb'],
                default => [$prefix],
            };

            $product = Product::whereIn('slug', $targets)->first();
            if (! $product) {
                continue;
            }

            $product->thumbnail = $imgPaths[0];
            $product->save();
            $this->deleteSvgGalleryImages($product->id);

            foreach ($imgPaths as $idx => $imgPath) {
                ProductImage::updateOrCreate(
                    ['product_id' => $product->id, 'path' => $imgPath],
                    ['sort_order' => $idx]
                );
            }
        }
    }

    private function applyCustomFallbackMappings(): void
    {
        foreach (self::CUSTOM_THUMBNAIL_MAP as $slug => $fallbackImg) {
            if (! is_file(public_path($fallbackImg))) {
                continue;
            }

            $product = Product::where('slug', $slug)->first();
            if (! $product || $this->hasProtectedRealThumbnail((string) $product->thumbnail)) {
                continue;
            }

            $mcImg = "images/catalog/mc/{$slug}-1.webp";
            $resolved = is_file(public_path($mcImg)) ? $mcImg : $fallbackImg;
            $this->assignFallbackThumbnail($product, $resolved);
        }
    }

    private function replaceRemainingSvgThumbnails(): void
    {
        Product::query()->where('thumbnail', 'like', '%.svg')->chunkById(50, function ($products) {
            foreach ($products as $product) {
                $fallback = match ($product->category?->slug) {
                    'macbook' => 'images/products/real/macbook-air-13-m3-2024-xoopyka7.webp',
                    'dien-thoai' => 'images/catalog/iphone-16-pro-max-64gb.webp',
                    'tablet' => 'images/products/real/ipad-air-11-m2-2024-8iswqipv.webp',
                    'pc-man-hinh' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',
                    default => 'images/products/real/dell-xps-13-9340-ultra-7-rvop3eoq.webp',
                };

                if (is_file(public_path($fallback))) {
                    $this->assignFallbackThumbnail($product, $fallback);
                }
            }
        });
    }

    private function rebalanceFeaturedProducts(): void
    {
        Product::query()->update(['is_featured' => 0]);

        $featuredSlugs = [
            'dell-xps-13-9340-ultra-7',
            'asus-rog-strix-g16-2024',
            'macbook-air-13-m3-2024',
            'macbook-pro-14-m4-2024',
            'pc-gaming-rtx-4060-ryzen-5',
            'lenovo-ideapad-slim-5-14',
            Product::where('slug', 'iphone-16-pro-max')->exists() ? 'iphone-16-pro-max' : 'iphone-16-pro-max-256gb',
            'ipad-air-11-m2-2024',
        ];

        Product::whereIn('slug', $featuredSlugs)->update([
            'is_featured' => 1,
            'is_active' => 1,
            'updated_at' => now(),
        ]);
    }

    private function hasProtectedRealThumbnail(string $current): bool
    {
        if ($current === '' || ! is_file(public_path($current))) {
            return false;
        }

        return str_starts_with($current, 'images/products/real/')
            || str_starts_with($current, 'images/catalog/mc/')
            || str_starts_with($current, 'images/catalog/pv/');
    }

    private function assignFallbackThumbnail(Product $product, string $path): void
    {
        $product->thumbnail = $path;
        $product->save();
        $this->deleteSvgGalleryImages($product->id);

        ProductImage::firstOrCreate(
            ['product_id' => $product->id, 'path' => $path],
            ['sort_order' => 0]
        );
    }

    private function deleteSvgGalleryImages(int $productId): void
    {
        ProductImage::where('product_id', $productId)->where('path', 'like', '%.svg')->delete();
    }
}
