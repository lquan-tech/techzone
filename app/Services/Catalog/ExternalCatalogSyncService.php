<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageStorage;
use App\Services\RemoteImageFetcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ExternalCatalogSyncService
{
    public const DATA_DIR = 'database/data';

    /** @var array<string, int> */
    private array $brandIds = [];

    /** @var array<string, int> */
    private array $categoryIds = [];

    public function __construct(
        private readonly RemoteImageFetcher $fetcher,
        private readonly ProductImageStorage $imageStorage,
    ) {}

    public function warmLookups(): void
    {
        $this->brandIds = Brand::query()->pluck('id', 'slug')->all();
        $this->categoryIds = Category::query()->pluck('id', 'slug')->all();
    }

    public function resolveCategoryId(string $slug): ?int
    {
        if ($this->categoryIds === []) {
            $this->warmLookups();
        }

        return $this->categoryIds[$slug] ?? null;
    }

    public function resolveOrCreateBrandId(string $brandName): int
    {
        if ($this->brandIds === []) {
            $this->warmLookups();
        }

        $cleanName = $this->normalizeBrandName($brandName);
        $slug = Str::slug($cleanName);

        if ($slug === '') {
            $slug = 'khac';
            $cleanName = 'Khác';
        }

        if (! isset($this->brandIds[$slug])) {
            $brand = Brand::firstOrCreate(
                ['slug' => $slug],
                ['name' => $cleanName, 'is_active' => true]
            );
            $this->brandIds[$slug] = $brand->id;
        }

        return $this->brandIds[$slug];
    }

    private function normalizeBrandName(string $name): string
    {
        $lower = mb_strtolower(trim($name));

        return match (true) {
            str_contains($lower, 'asus') => 'ASUS',
            str_contains($lower, 'dell') => 'Dell',
            str_contains($lower, 'acer') => 'Acer',
            str_contains($lower, 'lenovo') => 'Lenovo',
            $lower === 'hp' || str_contains($lower, 'hewlett') => 'HP',
            str_contains($lower, 'apple') => 'Apple',
            $lower === 'msi' => 'MSI',
            str_contains($lower, 'samsung') => 'Samsung',
            $lower === 'lg' => 'LG',
            $lower === 'aoc' => 'AOC',
            str_contains($lower, 'nothing') => 'Nothing',
            str_contains($lower, 'gigabyte') => 'GIGABYTE',
            str_contains($lower, 'asrock') => 'ASRock',
            in_array($lower, ['xiaomi', 'redmi', 'poco'], true) => 'Xiaomi',
            str_contains($lower, 'oppo') => 'OPPO',
            str_contains($lower, 'oneplus') => 'OnePlus',
            str_contains($lower, 'vivo') || str_contains($lower, 'iqoo') => 'vivo',
            str_contains($lower, 'realme') => 'realme',
            str_contains($lower, 'google') => 'Google',
            str_contains($lower, 'phong') || $lower === 'pv' => 'Phong Vũ',
            str_contains($lower, 'viewsonic') => 'ViewSonic',
            default => trim($name) !== '' ? mb_convert_case(trim($name), MB_CASE_TITLE, 'UTF-8') : 'Khác',
        };
    }

    /**
     * Tải danh sách URL ảnh (tối đa $maxImages ảnh), lưu cố định dạng WebP trong public/images/catalog/{subdir}/.
     *
     * @param  array<int, string>  $urls
     * @param  array<int, string>  $headers
     * @return array<int, string>
     */
    public function downloadGallery(array $urls, string $subdir, string $baseSlug, array $headers = [], int $maxImages = 3): array
    {
        $saved = [];
        $index = 0;

        foreach ($urls as $url) {
            if (count($saved) >= $maxImages) {
                break;
            }

            $index++;
            $fileName = $baseSlug.'-'.$index.'.webp';
            $relativePath = 'images/catalog/'.trim($subdir, '/').'/'.$fileName;

            if (is_file(public_path($relativePath)) && filesize(public_path($relativePath)) > 500) {
                $saved[] = $relativePath;

                continue;
            }

            try {
                $downloaded = $this->fetcher->fetch($url, $headers);
                $storedPath = $this->imageStorage->storeCatalogWebp(
                    $downloaded['path'],
                    'images/catalog/'.trim($subdir, '/'),
                    $fileName,
                    900,
                    82
                );
                @unlink($downloaded['path']);
                $saved[] = $storedPath;
            } catch (Throwable) {
                if (isset($downloaded['path']) && is_file($downloaded['path'])) {
                    @unlink($downloaded['path']);
                }
            }
        }

        return $saved;
    }

    /**
     * Tải song song nhiều gallery cho hàng loạt sản phẩm qua curl_multi, nhanh hơn nhiều lần so với tải tuần tự.
     *
     * @param  array<string, array<int, string>>  $urlGroups  [key => [url1, url2, ...]]
     * @param  array<int, string>  $headers
     * @return array<string, array<int, string>> [key => [localPath1, ...]]
     */
    public function downloadGalleriesBatch(array $urlGroups, string $subdir, array $headers = [], int $maxImages = 3, int $concurrency = 16): array
    {
        $cleanSubdir = trim($subdir, '/');
        $savedByKey = [];
        $jobs = [];

        foreach ($urlGroups as $key => $urls) {
            $savedByKey[$key] = [];
            $slot = 0;

            foreach ($urls as $url) {
                if ($slot >= $maxImages) {
                    break;
                }

                $slot++;
                $fileName = $key.'-'.$slot.'.webp';
                $relativePath = 'images/catalog/'.$cleanSubdir.'/'.$fileName;
                $fullPath = public_path($relativePath);

                if (is_file($fullPath) && filesize($fullPath) > 500) {
                    $savedByKey[$key][] = $relativePath;

                    continue;
                }

                $jobs["{$key}|{$slot}"] = [
                    'key' => $key,
                    'url' => $url,
                    'fileName' => $fileName,
                    'relativePath' => $relativePath,
                ];
            }
        }

        if ($jobs === []) {
            return $savedByKey;
        }

        $urlMap = [];
        foreach ($jobs as $jobId => $job) {
            $urlMap[$jobId] = $job['url'];
        }

        $responses = $this->fetchBatch($urlMap, $headers, $concurrency, 25);

        foreach ($responses as $jobId => $binary) {
            if ($binary === '') {
                continue;
            }

            $job = $jobs[$jobId];
            $temp = tempnam(sys_get_temp_dir(), 'pv_img_');
            if ($temp === false) {
                continue;
            }

            try {
                file_put_contents($temp, $binary);
                $stored = $this->imageStorage->storeCatalogWebp(
                    $temp,
                    'images/catalog/'.$cleanSubdir,
                    $job['fileName'],
                    900,
                    82
                );
                $savedByKey[$job['key']][] = $stored;
            } catch (Throwable) {
                // Bỏ qua ảnh lỗi hoặc định dạng không hỗ trợ
            } finally {
                if (is_file($temp)) {
                    @unlink($temp);
                }
            }
        }

        return $savedByKey;
    }

    /**
     * Lưu sản phẩm từ JSON/importer vào DB theo SKU hoặc slug, gắn ảnh thật và giữ nguyên test baseline.
     *
     * @param  array<string, mixed>  $item
     */
    public function upsertProduct(array $item): ?Product
    {
        $existingSlug = $item['match_existing_slug'] ?? null;
        if ($existingSlug) {
            $product = Product::query()->where('slug', $existingSlug)->first();
            if ($product) {
                $this->applyImagesIfAvailable($product, $item['images'] ?? [], (bool) ($item['prefer_existing_real_images'] ?? true));

                // Bổ sung thông số còn thiếu (Camera, Màn hình) nhưng không phá cấu hình test/storage hiện tại
                if (! empty($item['enrich_specs']) && is_array($item['enrich_specs'])) {
                    DB::transaction(function () use ($product, $item) {
                        $locked = Product::lockForUpdate()->findOrFail($product->id);
                        $specs = $locked->specs ?? [];
                        foreach ($item['enrich_specs'] as $k => $v) {
                            if ($k !== 'storage_options' && blank($specs[$k] ?? null)) {
                                $specs[$k] = $v;
                            }
                        }
                        $locked->update(['specs' => $specs]);
                    });
                    $product->refresh();
                }

                return $product;
            }
        }

        $categoryId = $this->resolveCategoryId((string) $item['category_slug']);
        if (! $categoryId) {
            return null;
        }

        $brandId = $this->resolveOrCreateBrandId((string) ($item['brand'] ?? 'Khác'));
        $sku = (string) $item['sku'];
        $slug = (string) $item['slug'];

        $product = Product::query()
            ->where('sku', $sku)
            ->orWhere('slug', $slug)
            ->first();

        $attributes = [
            'category_id' => $categoryId,
            'brand_id' => $brandId,
            'name' => $item['name'],
            'slug' => $product?->slug ?? $slug,
            'sku' => $product?->sku ?? $sku,
            'short_description' => mb_substr((string) ($item['short_description'] ?? $item['name']), 0, 250),
            'description' => $item['description'] ?? '<p>'.e($item['short_description'] ?? $item['name']).'</p>',
            'price' => $item['price'],
            'sale_price' => $item['sale_price'] ?? null,
            'stock' => (int) ($item['stock'] ?? 15),
            'specs' => $item['specs'] ?? [],
            'warranty_months' => (int) ($item['warranty_months'] ?? 12),
            'sold_count' => $product?->sold_count ?? (int) ($item['sold_count'] ?? 25),
            'is_active' => true,
            'is_featured' => $product?->is_featured ?? (bool) ($item['is_featured'] ?? false),
        ];

        $images = array_values(array_filter(
            $item['images'] ?? [],
            fn ($p) => is_string($p) && is_file(public_path($p))
        ));

        if ($images !== []) {
            $attributes['thumbnail'] = $images[0];
        }

        if ($product) {
            // Snapshot data is not an inventory or price feed.
            foreach (['stock', 'sold_count', 'price', 'sale_price', 'is_active', 'is_featured', 'specs', 'warranty_months'] as $key) {
                unset($attributes[$key]);
            }
            if (str_starts_with((string) $product->thumbnail, ProductImageStorage::UPLOADS.'/')) {
                unset($attributes['thumbnail']);
            }
            $product->fill($attributes);
            $product->save();
        } else {
            // Đảm bảo slug duy nhất trước khi insert
            $candidateSlug = $slug;
            $suffix = 2;
            while (Product::query()->where('slug', $candidateSlug)->exists()) {
                $candidateSlug = $slug.'-'.$suffix++;
            }
            $attributes['slug'] = $candidateSlug;
            $product = Product::create($attributes);
        }

        if ($images !== []) {
            $this->replaceGallery($product, $images);
        }

        return $product;
    }

    /**
     * Gắn ảnh thật mới nếu sản phẩm chưa có ảnh trong images/products/real/ hoặc được phép nâng cấp.
     *
     * @param  array<int, string>  $images
     */
    private function applyImagesIfAvailable(Product $product, array $images, bool $keepRealDir = true): void
    {
        $valid = array_values(array_filter($images, fn ($p) => is_string($p) && is_file(public_path($p))));
        if ($valid === []) {
            return;
        }

        if (str_starts_with((string) $product->thumbnail, ProductImageStorage::UPLOADS.'/')
            || ($keepRealDir && $product->thumbnail && str_starts_with($product->thumbnail, 'images/products/real/') && is_file(public_path($product->thumbnail)))) {
            return;
        }

        $product->thumbnail = $valid[0];
        $product->save();
        $this->replaceGallery($product, $valid);
    }

    /**
     * @param  array<int, string>  $images
     */
    private function replaceGallery(Product $product, array $images): void
    {
        $product->images()->where('path', 'not like', ProductImageStorage::UPLOADS.'/%')->delete();
        foreach (array_values($images) as $idx => $path) {
            ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'sort_order' => $idx,
            ]);
        }
    }

    /**
     * Ghi snapshot JSON vào database/data/{fileName} để đồng bộ cross-DB (SQLite/MySQL) không cần cào lại khi deploy.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function saveSnapshot(string $fileName, array $items): string
    {
        $dir = base_path(self::DATA_DIR);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $path = $dir.DIRECTORY_SEPARATOR.$fileName;
        file_put_contents(
            $path,
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        return $path;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function loadSnapshot(string $fileName): array
    {
        $path = base_path(self::DATA_DIR.DIRECTORY_SEPARATOR.$fileName);
        if (! is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }

    /**
     * Ẩn các bản ghi TTC cũ bị tách lẻ dung lượng ở danh mục Điện thoại hoặc thay thế bởi nguồn chuẩn MobileCity/PhongVu.
     */
    public function cleanupLegacyClutter(bool $hideLegacyTtcPhonesAndComputing = true): int
    {
        if (! $hideLegacyTtcPhonesAndComputing) {
            return 0;
        }

        $targetCategoryIds = Category::query()
            ->whereIn('slug', ['dien-thoai', 'laptop', 'laptop-gaming', 'laptop-van-phong', 'laptop-do-hoa', 'macbook', 'pc-man-hinh'])
            ->pluck('id');

        if ($targetCategoryIds->isEmpty()) {
            return 0;
        }

        return DB::table('products')
            ->where('sku', 'like', 'TTC-%')
            ->whereIn('category_id', $targetCategoryIds)
            ->update([
                'is_active' => false,
                'is_featured' => false,
            ]);
    }

    /**
     * Helper chạy tải song song tối đa $concurrency URL cùng lúc qua curl_multi.
     *
     * @param  array<int|string, string>  $urls
     * @param  array<int, string>  $headers
     * @return array<int|string, string>
     */
    public function fetchBatch(array $urls, array $headers = [], int $concurrency = 8, int $timeout = 25): array
    {
        $results = [];
        $chunks = array_chunk($urls, $concurrency, true);

        foreach ($chunks as $chunk) {
            $mh = curl_multi_init();
            $handles = [];

            foreach ($chunk as $key => $url) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_ENCODING => '',
                    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                    CURLOPT_HTTPHEADER => $headers,
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[$key] = $ch;
            }

            do {
                $status = curl_multi_exec($mh, $active);
                if ($active) {
                    curl_multi_select($mh, 0.5);
                }
            } while ($active && $status === CURLM_OK);

            foreach ($handles as $key => $ch) {
                $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $body = curl_multi_getcontent($ch);
                $results[$key] = ($code === 200 && is_string($body)) ? $body : '';
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
            }

            curl_multi_close($mh);
        }

        return $results;
    }
}
