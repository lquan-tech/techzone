<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportTtcCatalog extends Command
{
    protected $signature = 'catalog:import-ttc {--per-category=100 : Số sản phẩm mỗi nhóm}';

    protected $description = 'Nhập catalog sản phẩm thật (tên, ảnh, giá) từ ttcenter.com.vn';

    private array $existingNames = [];

    private array $imageCache = [];

    private array $brandIds = [];

    private array $categoryIds = [];

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('per-category'));

        $this->existingNames = Product::query()->pluck('name')->map(fn ($name) => mb_strtolower($name))->all();
        $this->brandIds = Brand::query()->pluck('id', 'slug')->all();
        $this->categoryIds = Category::query()->pluck('id', 'slug')->all();

        $sources = [
            ['key' => 'laptop', 'page' => 'laptop-moi', 'limit' => $limit, 'category' => 'laptop-van-phong', 'warranty' => 24],
            ['key' => 'macbook', 'page' => 'macbook', 'limit' => $limit, 'category' => 'macbook', 'warranty' => 12],
            ['key' => 'ipad', 'page' => 'ipad', 'limit' => $limit, 'category' => 'tablet', 'warranty' => 12],
            ['key' => 'pc', 'page' => 'pc', 'limit' => max(1, $limit - 18), 'category' => 'pc-man-hinh', 'warranty' => 36],
            ['key' => 'monitor', 'page' => 'man-hinh-pc', 'limit' => 18, 'category' => 'pc-man-hinh', 'warranty' => 24],
            ['key' => 'accessory', 'page' => 'phu-kien', 'limit' => $limit, 'category' => 'phu-kien', 'warranty' => 12],
        ];

        foreach ($sources as $source) {
            $this->importSource($source);
        }

        $this->importPhones($limit);

        $this->newLine();
        $this->info('Tổng sản phẩm hiện tại: '.Product::query()->count());

        foreach (Category::query()->roots()->with('children')->get() as $root) {
            $ids = [$root->id, ...$root->children->pluck('id')->all()];
            $this->line(sprintf('  %-16s %d', $root->name, Product::query()->whereIn('category_id', $ids)->count()));
        }

        return self::SUCCESS;
    }

    private function importSource(array $source): void
    {
        try {
            $html = $this->fetch('https://ttcenter.com.vn/'.$source['page']);
        } catch (\Throwable $e) {
            $this->error("{$source['page']}: {$e->getMessage()}");

            return;
        }

        $items = array_slice($this->parse($html), 0, $source['limit']);
        $imported = 0;

        foreach ($items as $index => $item) {
            $categorySlug = $source['category'];

            if ($source['key'] === 'laptop') {
                $categorySlug = $this->laptopCategory($item['name']);
            }

            if ($this->importItem($item, $categorySlug, $source['warranty'], false)) {
                $imported++;
            }
        }

        $this->line(str_pad($source['key'], 12)." {$imported}/".count($items));
    }

    private function importPhones(int $limit): void
    {
        try {
            $html = $this->fetch('https://ttcenter.com.vn/iphone');
        } catch (\Throwable $e) {
            $this->error('iphone: '.$e->getMessage());

            return;
        }

        $baseItems = $this->parse($html);
        $items = $this->expandPhoneVariants($baseItems, $limit);
        $imported = 0;

        foreach ($items as $index => $item) {
            if ($this->importItem($item, 'dien-thoai', 12, false)) {
                $imported++;
            }
        }

        $this->line(str_pad('iphone', 12)." {$imported}/".count($items));
    }

    /**
     * Sinh biến thể dung lượng cho iPhone để đủ số lượng, dùng lại ảnh của model gốc.
     */
    private function expandPhoneVariants(array $items, int $limit): array
    {
        $multipliers = ['64GB' => 0.9, '128GB' => 1.0, '256GB' => 1.15, '512GB' => 1.35, '1TB' => 1.6];
        $variants = [];
        $seen = [];

        foreach ($items as $item) {
            $name = trim(preg_replace('/\s*\|\s*(New|Like New|CPO|99%)\s*$/iu', '', $item['name']));
            $storage = null;

            if (preg_match('/\b(64GB|128GB|256GB|512GB|1TB)\b/iu', $name, $match)) {
                $storage = strtoupper($match[1]);
                $baseName = trim(preg_replace('/\b(64GB|128GB|256GB|512GB|1TB)\b/iu', '', $name));
            } else {
                $baseName = $name;
            }

            $baseName = trim(preg_replace('/\s+/u', ' ', $baseName));
            $basePrice = (float) $item['price'];
            $baseFactor = $multipliers[$storage ?? '128GB'] ?? 1.0;

            foreach ($multipliers as $target => $factor) {
                if (count($variants) >= $limit) {
                    break 2;
                }

                $variantName = $baseName.' '.$target;
                $key = mb_strtolower($variantName);

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                $variants[] = [
                    'name' => $variantName,
                    'image' => $item['image'],
                    'price' => (int) round($basePrice * ($factor / $baseFactor) / 10000) * 10000,
                    'old_price' => null,
                ];
            }
        }

        return array_slice($variants, 0, $limit);
    }

    private function importItem(array $item, string $categorySlug, int $warranty, bool $featured): bool
    {
        $name = trim($item['name']);
        $lower = mb_strtolower($name);

        if ($name === '' || in_array($lower, $this->existingNames, true)) {
            return false;
        }

        $categoryId = $this->categoryIds[$categorySlug] ?? $this->categoryIds['laptop-van-phong'] ?? null;

        if (! $categoryId) {
            return false;
        }

        $slug = Str::slug($name);

        if (Product::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.substr(md5($name), 0, 5);
        }

        $path = $this->imageCache[$item['image']] ??= $this->downloadImage($item['image'], $slug);

        if ($path === null) {
            return false;
        }

        $brandName = $this->detectBrand($name);
        $brandId = $this->brandId($brandName);

        $oldPrice = $item['old_price'] ?? null;
        $current = (float) $item['price'];
        $price = $oldPrice !== null ? (float) $oldPrice : $current;
        $salePrice = $oldPrice !== null ? $current : null;

        $parts = array_map('trim', explode('|', $name));
        $config = count($parts) > 1 ? implode(' | ', array_slice($parts, 1)) : $name;

        $product = Product::create([
            'category_id' => $categoryId,
            'brand_id' => $brandId,
            'name' => $name,
            'slug' => $slug,
            'sku' => 'TTC-'.strtoupper(Str::random(8)),
            'short_description' => mb_substr($config, 0, 250),
            'description' => '<p>'.$name.'</p><p>Sản phẩm chính hãng, bảo hành '.$warranty.' tháng, hỗ trợ trả góp 0% và giao hàng toàn quốc.</p>',
            'price' => $price,
            'sale_price' => $salePrice,
            'stock' => rand(3, 60),
            'thumbnail' => $path,
            'specs' => [
                'Cấu hình' => $config,
                'Bảo hành' => $warranty.' tháng',
            ],
            'warranty_months' => $warranty,
            'sold_count' => rand(0, 800),
            'is_active' => true,
            'is_featured' => $featured,
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'path' => $path,
            'sort_order' => 0,
        ]);

        $this->existingNames[] = $lower;

        return true;
    }

    private function laptopCategory(string $name): string
    {
        if (preg_match('/(gaming|rog|nitro|legion|victus|katana|predator|loq|tuf)/iu', $name)) {
            return 'laptop-gaming';
        }

        if (preg_match('/(oled|đồ họa|do hoa|rtx|studio|creator|xps|zenbook|spectre)/iu', $name)) {
            return 'laptop-do-hoa';
        }

        return 'laptop-van-phong';
    }

    private function detectBrand(string $name): string
    {
        $brands = [
            'ASUS' => '/\basus\b/i', 'Acer' => '/\bacer\b/i', 'Dell' => '/\bdell\b/i',
            'HP' => '/\bhp\b/i', 'Lenovo' => '/\blenovo\b/i', 'MSI' => '/\bmsi\b/i',
            'Apple' => '/\b(macbook|iphone|ipad|apple)\b/i', 'Samsung' => '/\bsamsung\b/i',
            'LG' => '/\blg\b/i', 'Logitech' => '/\blogitech\b/i', 'Kingston' => '/\bkingston\b/i',
            'Dareu' => '/\bdareu\b/i', 'ViewSonic' => '/\bviewsonic\b/i', 'HKC' => '/\bhkc\b/i',
            'Gigabyte' => '/\bgigabyte\b/i', 'Xiaomi' => '/\bxiaomi\b/i', 'Sony' => '/\bsony\b/i',
            'Razer' => '/\brazer\b/i', 'Corsair' => '/\bcorsair\b/i', 'Edifier' => '/\bedifier\b/i',
        ];

        foreach ($brands as $brand => $pattern) {
            if (preg_match($pattern, $name)) {
                return $brand;
            }
        }

        return 'Khác';
    }

    private function brandId(string $name): ?int
    {
        $slug = Str::slug($name);

        if (! isset($this->brandIds[$slug])) {
            $brand = Brand::create(['name' => $name, 'slug' => $slug, 'is_active' => true]);
            $this->brandIds[$slug] = $brand->id;
        }

        return $this->brandIds[$slug];
    }

    private function downloadImage(string $url, string $slug): ?string
    {
        $directory = public_path('images/catalog');

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            return null;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 40,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124 Safari/537.36',
            CURLOPT_HTTPHEADER => ['Referer: https://ttcenter.com.vn/'],
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $binary = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($binary === false || $status !== 200 || $binary === '') {
            return null;
        }

        $image = @imagecreatefromstring($binary);

        if (! $image) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if (! imageistruecolor($image)) {
            $true = imagecreatetruecolor($width, $height);
            imagealphablending($true, false);
            imagesavealpha($true, true);
            imagecopy($true, $image, 0, 0, 0, 0, $width, $height);
            imagedestroy($image);
            $image = $true;
        }

        $max = 900;

        if (max($width, $height) > $max) {
            $ratio = $max / max($width, $height);
            $nw = max(1, (int) round($width * $ratio));
            $nh = max(1, (int) round($height * $ratio));
            $resized = imagecreatetruecolor($nw, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $nw, $nh, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        $file = $slug.'.webp';
        imagewebp($image, $directory.DIRECTORY_SEPARATOR.$file, 85);
        imagedestroy($image);

        return 'images/catalog/'.$file;
    }

    private function fetch(string $url): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/124 Safari/537.36',
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($body === false || $status !== 200 || $body === '') {
            throw new \RuntimeException("HTTP {$status}");
        }

        return $body;
    }

    /**
     * @return array<int, array{name: string, image: string, price: float, old_price: ?float}>
     */
    private function parse(string $html): array
    {
        $items = [];

        foreach (explode('class="img_product', $html) as $chunk) {
            if (! preg_match('#<img src="(https://ttcenter\.com\.vn/uploads/product/[^"]+)"[^>]*alt="([^"]*)"#i', $chunk, $img)) {
                continue;
            }

            if (! preg_match('#<div class="price_product">\s*<strong>([\d\.]+)đ</strong>#u', $chunk, $price)) {
                continue;
            }

            $name = trim(preg_replace('/\s+/u', ' ', html_entity_decode($img[2], ENT_QUOTES, 'UTF-8')));

            if ($name === '' || isset($items[$name])) {
                continue;
            }

            $current = (float) str_replace('.', '', $price[1]);
            $old = null;

            if (preg_match('#<div class="sale_product">\s*<span>([\d\.]+)đ</span>#u', $chunk, $sale)) {
                $old = (float) str_replace('.', '', $sale[1]);
            }

            $items[$name] = [
                'name' => $name,
                'image' => $img[1],
                'price' => $current,
                'old_price' => $old !== null && $old > $current ? $old : null,
            ];
        }

        return array_values($items);
    }
}
