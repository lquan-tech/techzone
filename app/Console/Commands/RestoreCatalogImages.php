<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Console\Command;

class RestoreCatalogImages extends Command
{
    protected $signature = 'catalog:restore-images';

    protected $description = 'Khôi phục toàn bộ ảnh thật (real WebP) từ catalog.sql và public/images cho tất cả sản phẩm';

    public function handle(): int
    {
        $path = database_path('dumps/catalog.sql');
        if (! file_exists($path)) {
            $this->error('Không tìm thấy database/dumps/catalog.sql');
            return self::FAILURE;
        }

        $this->info('1. Đang đọc dữ liệu ảnh thật từ database/dumps/catalog.sql...');
        $content = file_get_contents($path);

        // 1. Phục hồi thumbnail và gallery từ catalog.sql theo SLUG
        $catalogProducts = [];
        $idToSlug = [];
        $prodPos = strpos($content, 'INSERT INTO `products`');
        if ($prodPos !== false) {
            $imgPos = strpos($content, 'INSERT INTO `product_images`', $prodPos);
            $prodSql = substr($content, $prodPos, ($imgPos ? $imgPos - $prodPos : strlen($content)));

            preg_match_all(
                "/\\((\\d+),\\s*(\\d+),\\s*(\\d+),\\s*'([^']+)',\\s*'([^']+)',\\s*'([^']*)',\\s*'([^']*)',\\s*'([^']*)',\\s*([\\d\\.]+),\\s*([\\d\\.]+|NULL),\\s*(\\d+),\\s*'([^']+)',\\s*'([^']*)',\\s*(\\d+),\\s*(\\d+),\\s*(\\d+),\\s*(\\d+),/u",
                $prodSql,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $m) {
                $id = (int) $m[1];
                $name = $m[4];
                $slug = $m[5];
                $thumb = $m[12];
                $isFeatured = (int) $m[17];

                $idToSlug[$id] = $slug;
                $catalogProducts[$slug] = [
                    'id' => $id,
                    'name' => $name,
                    'thumbnail' => $thumb,
                    'is_featured' => $isFeatured,
                ];
            }
        }

        // Đọc product_images từ catalog.sql
        $catalogGallery = [];
        $imgPos = strpos($content, 'INSERT INTO `product_images`');
        if ($imgPos !== false) {
            $endPos = strpos($content, ";\n", $imgPos);
            $imgSql = substr($content, $imgPos, ($endPos ? $endPos - $imgPos : strlen($content)));

            preg_match_all(
                "/\\((\\d+),\\s*(\\d+),\\s*'([^']+)',\\s*(\\d+)/u",
                $imgSql,
                $imgMatches,
                PREG_SET_ORDER
            );

            foreach ($imgMatches as $im) {
                $prodId = (int) $im[2];
                $imgPath = $im[3];
                $sortOrder = (int) $im[4];

                $slug = $idToSlug[$prodId] ?? null;
                if ($slug) {
                    $catalogGallery[$slug][] = [
                        'path' => $imgPath,
                        'sort_order' => $sortOrder,
                    ];
                }
            }
        }

        $restoredFromSql = 0;
        foreach ($catalogProducts as $slug => $info) {
            $prod = Product::where('slug', $slug)->first();
            if ($prod) {
                if ($info['thumbnail'] && file_exists(public_path($info['thumbnail']))) {
                    $prod->thumbnail = $info['thumbnail'];
                    $prod->is_featured = $info['is_featured'];
                    $prod->save();
                    $restoredFromSql++;
                }

                if (! empty($catalogGallery[$slug])) {
                    // Xóa ảnh svg nếu có
                    ProductImage::where('product_id', $prod->id)->where('path', 'like', '%.svg')->delete();

                    foreach ($catalogGallery[$slug] as $gItem) {
                        if (file_exists(public_path($gItem['path']))) {
                            ProductImage::updateOrCreate(
                                ['product_id' => $prod->id, 'path' => $gItem['path']],
                                ['sort_order' => $gItem['sort_order']]
                            );
                        }
                    }
                }
            }
        }
        $this->info("Đã phục hồi dữ liệu catalog.sql cho {$restoredFromSql} sản phẩm.");

        // 2. Phục hồi 72 ảnh thật 4 góc chụp từ public/images/products/real/
        $this->info('2. Đang gắn ảnh thật 4 góc chụp từ public/images/products/real/...');
        $realDir = public_path('images/products/real');
        if (is_dir($realDir)) {
            $files = scandir($realDir);
            $realGroups = [];
            foreach ($files as $f) {
                if (str_ends_with($f, '.webp')) {
                    $prefix = preg_replace('/-[a-z0-9]{8}\.webp$/', '', $f);
                    $realGroups[$prefix][] = 'images/products/real/' . $f;
                }
            }

            foreach ($realGroups as $prefix => $imgPaths) {
                // Xác định slug khớp trong database
                $targets = match ($prefix) {
                    'iphone-16-128gb' => ['iphone-16', 'iphone-16-128gb'],
                    'iphone-16-pro-max-256gb' => ['iphone-16-pro-max', 'iphone-16-pro-max-256gb'],
                    default => [$prefix],
                };

                $prod = Product::whereIn('slug', $targets)->first();
                if ($prod) {
                    $prod->thumbnail = $imgPaths[0];
                    $prod->save();

                    // Xóa ảnh SVG
                    ProductImage::where('product_id', $prod->id)->where('path', 'like', '%.svg')->delete();

                    foreach ($imgPaths as $idx => $imgPath) {
                        ProductImage::updateOrCreate(
                            ['product_id' => $prod->id, 'path' => $imgPath],
                            ['sort_order' => $idx]
                        );
                    }
                }
            }
        }

        // 3. Gán ảnh thật WebP cho các model cấu hình khác (MacBook, PC, iPhone, Android)
        $this->info('3. Đang gán ảnh thật WebP cho các biến thể máy và dòng iPhone...');
        $customMap = [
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

            // iPhone X -> iPhone 15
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

            // iPhone 16 series
            'iphone-16' => 'images/products/real/iphone-16-128gb-eemj29tf.webp',
            'iphone-16-plus' => 'images/catalog/iphone-16-64gb.webp',
            'iphone-16-pro' => 'images/catalog/iphone-16-pro-64gb.webp',
            'iphone-16-pro-max' => 'images/products/real/iphone-16-pro-max-256gb-5pxasycy.webp',

            // iPhone 17 series
            'iphone-17' => 'images/catalog/iphone-17-64gb.webp',
            'iphone-17-air' => 'images/catalog/iphone-air-64gb.webp',
            'iphone-17-pro' => 'images/catalog/iphone-17-pro-64gb.webp',
            'iphone-17-pro-max' => 'images/catalog/iphone-17-pro-max-64gb.webp',

            // iPhone 18 series & Duo
            'iphone-18' => 'images/catalog/iphone-17-64gb.webp',
            'iphone-18-plus' => 'images/catalog/iphone-17-64gb.webp',
            'iphone-18-pro' => 'images/catalog/iphone-17-pro-64gb.webp',
            'iphone-18-pro-max' => 'images/catalog/iphone-17-pro-max-64gb.webp',
            'iphone-duo' => 'images/catalog/iphone-air-64gb.webp',
            'iphone-duo-pro' => 'images/catalog/iphone-air-64gb.webp',

            // Android
            'samsung-galaxy-s24-ultra' => 'images/catalog/iphone-16-pro-max-64gb.webp',
            'samsung-galaxy-a55-5g' => 'images/catalog/iphone-16-64gb.webp',
            'xiaomi-14' => 'images/catalog/iphone-16-pro-64gb.webp',
            'oppo-reno-12-5g' => 'images/catalog/iphone-16-64gb.webp',
        ];

        foreach ($customMap as $cSlug => $cImg) {
            if (file_exists(public_path($cImg))) {
                $p = Product::where('slug', $cSlug)->first();
                if ($p) {
                    $cur = (string) $p->thumbnail;
                    if (
                        $cur !== ''
                        && (str_starts_with($cur, 'images/products/real/')
                            || str_starts_with($cur, 'images/catalog/mc/')
                            || str_starts_with($cur, 'images/catalog/pv/'))
                        && is_file(public_path($cur))
                    ) {
                        continue;
                    }

                    // Ưu tiên ảnh thật đã tải từ MobileCity/PhongVu nếu tồn tại theo slug
                    $mcImg = "images/catalog/mc/{$cSlug}-1.webp";
                    $resolved = is_file(public_path($mcImg)) ? $mcImg : $cImg;

                    $p->thumbnail = $resolved;
                    $p->save();

                    ProductImage::where('product_id', $p->id)->where('path', 'like', '%.svg')->delete();
                    ProductImage::firstOrCreate(
                        ['product_id' => $p->id, 'path' => $resolved],
                        ['sort_order' => 0]
                    );
                }
            }
        }

        // Đảm bảo không còn sản phẩm nào dùng ảnh placeholder SVG
        Product::query()->where('thumbnail', 'like', '%.svg')->chunkById(50, function ($prods) {
            foreach ($prods as $p) {
                $fallback = match ($p->category?->slug) {
                    'macbook' => 'images/products/real/macbook-air-13-m3-2024-xoopyka7.webp',
                    'dien-thoai' => 'images/catalog/iphone-16-pro-max-64gb.webp',
                    'tablet' => 'images/products/real/ipad-air-11-m2-2024-8iswqipv.webp',
                    'pc-man-hinh' => 'images/products/real/pc-gaming-rtx-4060-ryzen-5-85xtg7ga.webp',
                    default => 'images/products/real/dell-xps-13-9340-ultra-7-rvop3eoq.webp',
                };
                if (file_exists(public_path($fallback))) {
                    $p->thumbnail = $fallback;
                    $p->save();

                    ProductImage::where('product_id', $p->id)->where('path', 'like', '%.svg')->delete();
                    ProductImage::firstOrCreate(
                        ['product_id' => $p->id, 'path' => $fallback],
                        ['sort_order' => 0]
                    );
                }
            }
        });

        // 4. Cân bằng sản phẩm nổi bật trang chủ (đa dạng ngành hàng: Laptop, MacBook, Gaming, PC, Phone, Tablet)
        $this->info('4. Đang thiết lập 8 sản phẩm nổi bật đa dạng ngành hàng cho trang chủ...');

        // Tắt cờ featured của toàn bộ điện thoại và sản phẩm khác trước
        Product::query()->update(['is_featured' => 0]);

        $featuredSlugs = [
            'dell-xps-13-9340-ultra-7',       // Ultrabook cao cấp
            'asus-rog-strix-g16-2024',        // Laptop Gaming
            'macbook-air-13-m3-2024',         // MacBook Air
            'macbook-pro-14-m4-2024',         // MacBook Pro
            'pc-gaming-rtx-4060-ryzen-5',     // PC Gaming
            'lenovo-ideapad-slim-5-14',       // Laptop Văn phòng
            'iphone-16-pro-max',              // Flagship Điện thoại
            'ipad-air-11-m2-2024',            // Tablet
        ];

        // Nếu 'iphone-16-pro-max' không có thì thử 'iphone-16-pro-max-256gb'
        if (! Product::where('slug', 'iphone-16-pro-max')->exists()) {
            $featuredSlugs[6] = 'iphone-16-pro-max-256gb';
        }

        foreach ($featuredSlugs as $fSlug) {
            Product::where('slug', $fSlug)->update([
                'is_featured' => 1,
                'is_active' => 1,
                'updated_at' => now(),
            ]);
        }

        $this->info('Hoàn tất phục hồi ảnh thật và cân bằng sản phẩm trang chủ thành công!');

        return self::SUCCESS;
    }
}
