<?php

namespace App\Services\Catalog;

use App\Models\Product;
use Illuminate\Support\Str;

class MobileCityImporter
{
    /**
     * Danh sách danh mục MobileCity ưu tiên máy chính hãng & dòng mới trước, tránh hàng cũ/sửa chữa.
     *
     * @var array<int, array{slug: string, brand: string, allowUsed: bool}>
     */
    private const SOURCES = [
        ['slug' => 'dien-thoai-iphone-chinh-hang-vna', 'brand' => 'Apple', 'allowUsed' => false],
        ['slug' => 'dien-thoai-apple', 'brand' => 'Apple', 'allowUsed' => true],
        ['slug' => 'dien-thoai-samsung-chinh-hang', 'brand' => 'Samsung', 'allowUsed' => false],
        ['slug' => 'dien-thoai-samsung', 'brand' => 'Samsung', 'allowUsed' => false],
        ['slug' => 'dien-thoai-xiaomi', 'brand' => 'Xiaomi', 'allowUsed' => false],
        ['slug' => 'dien-thoai-redmi', 'brand' => 'Xiaomi', 'allowUsed' => false],
        ['slug' => 'dien-thoai-poco', 'brand' => 'Xiaomi', 'allowUsed' => false],
        ['slug' => 'dien-thoai-oppo', 'brand' => 'OPPO', 'allowUsed' => false],
        ['slug' => 'dien-thoai-oneplus', 'brand' => 'OnePlus', 'allowUsed' => false],
        ['slug' => 'dien-thoai-vivo', 'brand' => 'vivo', 'allowUsed' => false],
        ['slug' => 'dien-thoai-realme', 'brand' => 'realme', 'allowUsed' => false],
        ['slug' => 'dien-thoai-google', 'brand' => 'Google', 'allowUsed' => false],
        ['slug' => 'dien-thoai-asus', 'brand' => 'ASUS', 'allowUsed' => false],
    ];

    /**
     * Map canonical slug -> slug sản phẩm core của TechZone để nâng cấp ảnh thật & tránh trùng thẻ.
     *
     * @var array<string, string>
     */
    private const CORE_SEEDED_MAP = [
        'iphone-x' => 'iphone-x',
        'iphone-xr' => 'iphone-xr',
        'iphone-xs' => 'iphone-xs',
        'iphone-xs-max' => 'iphone-xs-max',
        'iphone-11' => 'iphone-11',
        'iphone-11-pro' => 'iphone-11-pro',
        'iphone-11-pro-max' => 'iphone-11-pro-max',
        'iphone-se-2022' => 'iphone-se-2022',
        'iphone-se-3' => 'iphone-se-2022',
        'iphone-12-mini' => 'iphone-12-mini',
        'iphone-12' => 'iphone-12',
        'iphone-12-pro' => 'iphone-12-pro',
        'iphone-12-pro-max' => 'iphone-12-pro-max',
        'iphone-13-mini' => 'iphone-13-mini',
        'iphone-13' => 'iphone-13',
        'iphone-13-pro' => 'iphone-13-pro',
        'iphone-13-pro-max' => 'iphone-13-pro-max',
        'iphone-14' => 'iphone-14',
        'iphone-14-plus' => 'iphone-14-plus',
        'iphone-14-pro' => 'iphone-14-pro',
        'iphone-14-pro-max' => 'iphone-14-pro-max',
        'iphone-15' => 'iphone-15',
        'iphone-15-plus' => 'iphone-15-plus',
        'iphone-15-pro' => 'iphone-15-pro',
        'iphone-15-pro-max' => 'iphone-15-pro-max',
        'iphone-16' => 'iphone-16',
        'iphone-16-plus' => 'iphone-16-plus',
        'iphone-16-pro' => 'iphone-16-pro',
        'iphone-16-pro-max' => 'iphone-16-pro-max',
        'iphone-17' => 'iphone-17',
        'iphone-17-air' => 'iphone-17-air',
        'iphone-17-pro' => 'iphone-17-pro',
        'iphone-17-pro-max' => 'iphone-17-pro-max',
        'iphone-18' => 'iphone-18',
        'iphone-18-plus' => 'iphone-18-plus',
        'iphone-18-pro' => 'iphone-18-pro',
        'iphone-18-pro-max' => 'iphone-18-pro-max',
        'samsung-galaxy-s24-ultra' => 'samsung-galaxy-s24-ultra',
        'samsung-galaxy-a55' => 'samsung-galaxy-a55-5g',
        'xiaomi-14' => 'xiaomi-14',
        'oppo-reno12' => 'oppo-reno-12-5g',
        'oppo-reno-12' => 'oppo-reno-12-5g',
    ];

    public function __construct(
        private readonly ExternalCatalogSyncService $sync,
    ) {}

    /**
     * @return array{imported: int, enriched: int, skipped: int, snapshot_count: int}
     */
    public function import(int $perCategory = 16, ?callable $log = null): array
    {
        $this->sync->warmLookups();

        $candidates = [];
        $seenCanonical = [];

        foreach (self::SOURCES as $source) {
            $url = 'https://mobilecity.vn/'.$source['slug'];
            $html = $this->sync->fetchBatch([$url], ['Referer: https://mobilecity.vn/'], 1)[0] ?? '';

            if ($html === '') {
                $log && $log("⚠ Không tải được danh mục {$source['slug']}");

                continue;
            }

            $list = $this->parseCategoryCards($html, $source['brand'], $source['allowUsed']);
            $taken = 0;

            foreach ($list as $card) {
                $canonical = $card['canonical'];
                if (isset($seenCanonical[$canonical])) {
                    continue;
                }

                $seenCanonical[$canonical] = true;
                $candidates[$card['url']] = $card;
                $taken++;

                if ($taken >= $perCategory) {
                    break;
                }
            }

            $log && $log(sprintf('• MobileCity %-32s: chọn %d mẫu', $source['slug'], $taken));
        }

        // Bổ sung tìm kiếm trực tiếp các model lõi chưa xuất hiện ở trang 1 (vd: S24 Ultra, A55, Reno12, iPhone X/17...)
        $this->appendMissingCoreModels($candidates, $seenCanonical, $log);

        $log && $log('⏳ Đang tải chi tiết cấu hình, dung lượng & gallery của '.count($candidates).' mẫu điện thoại...');

        $detailBodies = $this->sync->fetchBatch(
            array_combine(array_keys($candidates), array_keys($candidates)),
            ['Referer: https://mobilecity.vn/'],
            8,
            25
        );

        $parsedMap = [];
        $urlGroups = [];
        $skipped = 0;

        foreach ($candidates as $url => $card) {
            $detailHtml = $detailBodies[$url] ?? '';
            if ($detailHtml === '') {
                $skipped++;

                continue;
            }

            $parsed = $this->parseDetail($detailHtml, $card);
            if ($parsed === null) {
                $skipped++;

                continue;
            }

            $fileSlug = $parsed['file_slug'];
            $parsedMap[$url] = $parsed;
            $urlGroups[$fileSlug] = $parsed['remote_images'];
        }

        $log && $log('⏳ Đang tải song song bộ ảnh thật WebP cho '.count($urlGroups).' mẫu điện thoại MobileCity...');
        $galleries = $this->sync->downloadGalleriesBatch($urlGroups, 'mc', ['Referer: https://mobilecity.vn/'], 3, 16);

        $snapshotItems = [];
        $imported = 0;
        $enriched = 0;

        foreach ($parsedMap as $url => $parsed) {
            $item = $parsed['payload'];
            $localImages = $galleries[$parsed['file_slug']] ?? [];

            if ($localImages === []) {
                $skipped++;

                continue;
            }

            $item['images'] = $localImages;

            $product = $this->sync->upsertProduct($item);
            if ($product) {
                $snapshotItems[] = $item;
                if (! empty($item['match_existing_slug'])) {
                    $enriched++;
                } else {
                    $imported++;
                }
                $log && $log("  ✓ {$product->name} (".count($localImages).' ảnh)');
            } else {
                $skipped++;
            }
        }

        $this->sync->saveSnapshot('mobilecity_phones.json', $snapshotItems);

        return [
            'imported' => $imported,
            'enriched' => $enriched,
            'skipped' => $skipped,
            'snapshot_count' => count($snapshotItems),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseCategoryCards(string $html, string $brand, bool $allowUsed): array
    {
        $chunks = preg_split('/<div[^>]*class="product-item-image"[^>]*>/i', $html);
        if (! is_array($chunks) || count($chunks) < 2) {
            return [];
        }

        array_shift($chunks);
        $items = [];

        foreach ($chunks as $chunk) {
            if (! preg_match('/<p class="name">\s*<a href="([^"]+)">([^<]+)<\/a>/is', $chunk, $nm)) {
                continue;
            }

            $url = trim($nm[1]);
            $rawName = trim(preg_replace('/\s+/u', ' ', html_entity_decode($nm[2], ENT_QUOTES, 'UTF-8')));
            $lower = mb_strtolower($rawName);

            if ($url === '' || $rawName === '' || ! str_contains($url, '.html')) {
                continue;
            }

            // Bỏ qua đồng hồ, phụ kiện, dịch vụ sửa chữa
            if (preg_match('/(apple watch|watch|ốp lưng|cường lực|thay pin|thay màn|ép kính|tai nghe|sạc|cáp|pin dự phòng|ipad|tablet|máy tính bảng)/iu', $lower)) {
                continue;
            }

            $isUsed = (bool) preg_match('/(\bcũ\b|likenew|like new|98%|99%|trưng bày|lock\b)/iu', $lower);
            $canonical = $this->canonicalSlug($rawName);

            // Chỉ giữ bản cũ nếu đó là model iPhone cổ điển đã có trong Core Catalog để lấy ảnh thật
            if ($isUsed && (! $allowUsed || ! isset(self::CORE_SEEDED_MAP[$canonical]))) {
                continue;
            }

            // Bỏ qua các bản ghi lặp tên quá dị (như "Fullbox", "Cũ 98%" nếu không cần)
            $thumbUrl = null;
            if (preg_match('/data-original="(https:\/\/cdn\.mobilecity\.vn\/[^"]+)"/i', $chunk, $im)) {
                $thumbUrl = $im[1];
            }

            $price = 0.0;
            if (preg_match('/<p class="price">\s*([\d\.]+)\s*₫/u', $chunk, $pm)) {
                $price = (float) str_replace('.', '', $pm[1]);
            }

            if ($price < 1500000) {
                continue;
            }

            $clean = $this->cleanDisplayName($rawName);

            $items[] = [
                'raw_name' => $rawName,
                'clean_name' => $clean,
                'canonical' => $canonical,
                'url' => $url,
                'brand' => $this->detectPhoneBrand($clean, $brand),
                'list_thumb' => $thumbUrl,
                'list_price' => $price,
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $card
     * @return ?array{file_slug: string, remote_images: array<int, string>, payload: array<string, mixed>}
     */
    private function parseDetail(string $html, array $card): ?array
    {
        $canonical = $card['canonical'];
        $matchedExisting = self::CORE_SEEDED_MAP[$canonical] ?? null;

        // 1. Lấy giá hiện tại & giá gốc (nếu có giảm giá)
        $basePrice = (float) $card['list_price'];
        if (preg_match('/<div[^>]*class="[^"]*price-product[^"]*"[^>]*>.*?class="price"[^>]*>\s*([\d\.]+)\s*₫/is', $html, $pm)) {
            $parsedPrice = (float) str_replace('.', '', $pm[1]);
            if ($parsedPrice >= 1500000) {
                $basePrice = $parsedPrice;
            }
        }

        $oldPrice = null;
        if (preg_match('/class="price-old"[^>]*>\s*([\d\.]+)\s*₫/is', $html, $opm)) {
            $parsedOld = (float) str_replace('.', '', $opm[1]);
            if ($parsedOld > $basePrice) {
                $oldPrice = $parsedOld;
            }
        }

        // 2. Trích xuất các tùy chọn dung lượng (storage_options) từ phone_variants JSON
        $storageOptions = $this->extractStorageOptions($html, $basePrice, $oldPrice);
        if ($storageOptions !== []) {
            $basePrice = (float) ($storageOptions[0]['sale_price'] ?? $storageOptions[0]['price']);
        }

        // 3. Trích xuất thông số kỹ thuật từ bảng specs
        $specs = $this->extractSpecsTable($html);
        if ($storageOptions !== []) {
            $specs['Bộ nhớ'] = implode(' / ', array_column($storageOptions, 'storage'));
            $specs['storage_options'] = $storageOptions;
        }

        // 4. Trích xuất ảnh thật từ slide sản phẩm (tránh logo/ảnh bài viết)
        $galleryUrls = $this->extractGalleryImages($html, $card['list_thumb'] ?? null);
        if ($galleryUrls === []) {
            return null;
        }

        $cleanName = $card['clean_name'];
        $slug = Str::slug($cleanName);
        if ($slug === '') {
            return null;
        }

        $chip = $specs['Chip'] ?? '';
        $ram = $specs['RAM'] ?? '';
        $screen = $specs['Màn hình'] ?? '';
        $pin = $specs['Pin'] ?? '';
        $shortParts = array_filter([$screen, $chip, $ram ? 'RAM '.$ram : null, $pin ? 'Pin '.$pin : null]);
        $shortDesc = $shortParts !== [] ? implode(', ', $shortParts).'.' : $cleanName.' chính hãng tại TECHZONE.';

        $price = $oldPrice ?? $basePrice;
        $salePrice = $oldPrice !== null ? $basePrice : null;

        if ($storageOptions !== []) {
            $price = (float) $storageOptions[0]['price'];
            $salePrice = $storageOptions[0]['sale_price'];
        }

        $enrichSpecs = array_filter([
            'Camera' => $specs['Camera'] ?? null,
            'Màn hình' => $specs['Màn hình'] ?? null,
        ]);

        return [
            'file_slug' => $matchedExisting ?? $slug,
            'remote_images' => $galleryUrls,
            'payload' => [
                'source' => 'mobilecity',
                'match_existing_slug' => $matchedExisting,
                'prefer_existing_real_images' => true,
                'enrich_specs' => $enrichSpecs,
                'category_slug' => 'dien-thoai',
                'brand' => $card['brand'],
                'name' => $cleanName,
                'slug' => $slug,
                'sku' => 'MC-'.strtoupper(substr(md5($card['url']), 0, 8)),
                'short_description' => mb_substr($shortDesc, 0, 250),
                'price' => $price,
                'sale_price' => $salePrice,
                'stock' => 25,
                'warranty_months' => 12,
                'sold_count' => random_int(35, 320),
                'is_featured' => false,
                'specs' => $specs,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extractStorageOptions(string $html, float $fallbackPrice, ?float $oldPrice): array
    {
        if (! preg_match('/let\s+phone_variants\s*=\s*(\[.*?\]);/is', $html, $m)) {
            return [];
        }

        $variants = json_decode($m[1], true);
        if (! is_array($variants) || $variants === []) {
            return [];
        }

        // Ưu tiên biến thể mới (bỏ 98%/99%/cũ/lock nếu có biến thể thường)
        $cleanVariants = array_values(array_filter($variants, function ($v) {
            $t = mb_strtolower((string) ($v['variant_text'] ?? ''));

            return $t !== '' && ! preg_match('/(98%|99%|\bcũ\b|lock\b|máy trần)/iu', $t);
        }));

        $pool = $cleanVariants !== [] ? $cleanVariants : $variants;
        $byStorage = [];

        foreach ($pool as $v) {
            $text = (string) ($v['variant_text'] ?? '');
            $price = (float) ($v['price'] ?? 0);

            if ($price < 1500000) {
                continue;
            }

            if (preg_match('/\b(64GB|128GB|256GB|512GB|1TB|2TB)\b/i', $text, $cap)) {
                $storage = strtoupper($cap[1]);
                if (! isset($byStorage[$storage]) || $price < $byStorage[$storage]) {
                    $byStorage[$storage] = $price;
                }
            }
        }

        if ($byStorage === []) {
            return [];
        }

        $order = ['64GB' => 1, '128GB' => 2, '256GB' => 3, '512GB' => 4, '1TB' => 5, '2TB' => 6];
        uksort($byStorage, fn ($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        $discountRatio = ($oldPrice !== null && $fallbackPrice > 0 && $oldPrice > $fallbackPrice)
            ? ($oldPrice / $fallbackPrice)
            : null;

        $options = [];
        foreach ($byStorage as $storage => $minPrice) {
            $origPrice = $discountRatio !== null
                ? (int) round(($minPrice * $discountRatio) / 10000) * 10000
                : $minPrice;

            $options[] = [
                'storage' => $storage,
                'price' => $origPrice,
                'sale_price' => $discountRatio !== null ? $minPrice : null,
                'stock' => 15,
            ];
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    private function extractSpecsTable(string $html): array
    {
        $specs = [];

        if (! preg_match('/<table[^>]*>(.*?)<\/table>/is', $html, $tbl)) {
            return $specs;
        }

        preg_match_all('/<tr[^>]*>\s*<t[dh][^>]*>(.*?)<\/t[dh]>\s*<t[dh][^>]*>(.*?)<\/t[dh]>/is', $tbl[1], $rows, PREG_SET_ORDER);

        $raw = [];
        foreach ($rows as $row) {
            $k = trim(preg_replace('/\s+/u', ' ', str_replace(':', '', html_entity_decode(strip_tags($row[1]), ENT_QUOTES, 'UTF-8'))));
            $v = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(["<br>", "<br/>", "<br />", "</p>"], ' ', $row[2])), ENT_QUOTES, 'UTF-8')));
            if ($k !== '' && $v !== '') {
                $raw[mb_strtolower($k)] = $v;
            }
        }

        if (isset($raw['màn hình'])) {
            $scr = $raw['màn hình'];
            $inch = '';
            if (preg_match('/(\d+(?:\.\d+)?)\s*(?:inches|inch|")/i', $scr, $im)) {
                $inch = $im[1].'" ';
            }
            $type = '';
            if (preg_match('/(LTPO AMOLED|Super Retina XDR|Super Retina OLED|Dynamic AMOLED 2X|Dynamic AMOLED|AMOLED|OLED|IPS LCD|Liquid Retina)/i', $scr, $tm)) {
                $type = $tm[1];
            }
            $hz = '';
            if (preg_match('/(\d+Hz)/i', $scr, $hm)) {
                $hz = ' '.$hm[1];
            }
            $specs['Màn hình'] = trim($inch.$type.$hz) ?: mb_substr($scr, 0, 90);
        }

        if (isset($raw['cpu'])) {
            $cpu = $raw['cpu'];
            // Lấy dòng đầu gọn gàng (Vd: Qualcomm Snapdragon 8 Elite (3 nm))
            if (preg_match('/^([^()\n]+(?:\([^)]+\))?)/u', $cpu, $cm)) {
                $chipName = trim(str_replace(['Qualcomm ', 'Mediatek '], ['', 'MediaTek '], $cm[1]));
                $specs['Chip'] = mb_substr($chipName, 0, 75);
            } else {
                $specs['Chip'] = mb_substr($cpu, 0, 75);
            }
        }

        if (isset($raw['ram'])) {
            if (preg_match('/(\d+(?:-\d+)?\s*GB)/i', $raw['ram'], $rm)) {
                $specs['RAM'] = str_replace(' ', '', strtoupper($rm[1]));
            } else {
                $specs['RAM'] = mb_substr($raw['ram'], 0, 30);
            }
        }

        if (isset($raw['bộ nhớ trong'])) {
            $specs['Bộ nhớ'] = mb_substr($raw['bộ nhớ trong'], 0, 60);
        }

        if (isset($raw['camera sau'])) {
            preg_match_all('/\b\d+\s*MP\b/i', $raw['camera sau'], $cams);
            if (! empty($cams[0])) {
                $specs['Camera'] = implode(' + ', array_slice(array_map(fn ($c) => str_replace(' ', '', strtoupper($c)), $cams[0]), 0, 3));
            } else {
                $specs['Camera'] = mb_substr($raw['camera sau'], 0, 70);
            }
        }

        if (isset($raw['dung lượng pin'])) {
            if (preg_match('/(\d{4})\s*mAh/i', $raw['dung lượng pin'], $bm)) {
                $specs['Pin'] = $bm[1].'mAh';
            } else {
                $specs['Pin'] = mb_substr($raw['dung lượng pin'], 0, 40);
            }
        }

        if (isset($raw['hệ điều hành'])) {
            if (preg_match('/((?:iOS|Android|HyperOS|One UI|ColorOS)\s*[\d.]*)/i', $raw['hệ điều hành'], $om)) {
                $specs['HĐH'] = trim($om[1]);
            } else {
                $specs['HĐH'] = mb_substr($raw['hệ điều hành'], 0, 40);
            }
        }

        return $specs;
    }

    /**
     * @return array<int, string>
     */
    private function extractGalleryImages(string $html, ?string $fallbackThumb): array
    {
        $urls = [];
        $section = $html;

        if (preg_match('/<div class="product-slide-image"[^>]*>(.*?)<div class="product-price/is', $html, $sec)) {
            $section = $sec[1];
        }

        preg_match_all('/https:\/\/cdn\.mobilecity\.vn\/mobilecity-vn\/images\/[^"\'\s<>]+\.(?:webp|jpg|jpeg|png)(?:\.webp)?/i', $section, $matches);

        $seenKeys = [];
        foreach ($matches[0] ?? [] as $u) {
            $lower = strtolower($u);
            if (preg_match('/(logo|icon|banner|load_video|bao-hanh|khuyen-mai)/i', $lower)) {
                continue;
            }

            // Khử trùng giữa abc.jpg và abc.jpg.webp (ưu tiên bản đứng trước / webp)
            $dedupeKey = preg_replace('/\.webp$/i', '', $lower);
            if (isset($seenKeys[$dedupeKey])) {
                continue;
            }

            $seenKeys[$dedupeKey] = true;
            $urls[] = $u;
        }

        if ($urls === [] && $fallbackThumb) {
            $urls[] = $fallbackThumb;
        }

        return array_slice($urls, 0, 4);
    }

    private function cleanDisplayName(string $raw): string
    {
        $name = preg_replace('/^Điện thoại\s+/iu', '', $raw);
        $name = preg_replace('/\s*\((?!(?:2a|2b)\b)[^)]*\)/iu', '', (string) $name);
        $name = preg_replace('/\s*-\s*Giảm giá.*$/iu', '', (string) $name);
        $name = preg_replace('/\s*-\s*Chính hãng.*$/iu', '', (string) $name);
        $name = preg_replace('/\s+Chính hãng(?:\s+VN\/A|\s+Việt Nam)?\b/iu', '', (string) $name);
        $name = preg_replace('/\s+(?:Cũ đẹp như mới|CPO Quốc tế|Nhật Bản|Mới 100%)\b/iu', '', (string) $name);
        $name = preg_replace('/\s+/u', ' ', trim((string) $name));

        return trim((string) $name, " -|");
    }

    private function detectPhoneBrand(string $name, string $fallback): string
    {
        $lower = mb_strtolower($name);

        return match (true) {
            str_contains($lower, 'nothing') || str_contains($lower, 'cmf') => 'Nothing',
            str_contains($lower, 'iphone') || str_contains($lower, 'apple') => 'Apple',
            str_contains($lower, 'samsung') || str_contains($lower, 'galaxy') => 'Samsung',
            str_contains($lower, 'xiaomi') || str_contains($lower, 'redmi') || str_contains($lower, 'poco') => 'Xiaomi',
            str_contains($lower, 'oppo') => 'OPPO',
            str_contains($lower, 'oneplus') => 'OnePlus',
            str_contains($lower, 'vivo') || str_contains($lower, 'iqoo') => 'vivo',
            str_contains($lower, 'realme') => 'realme',
            str_contains($lower, 'pixel') || str_contains($lower, 'google') => 'Google',
            str_contains($lower, 'asus') || str_contains($lower, 'rog phone') || str_contains($lower, 'zenfone') => 'ASUS',
            default => $fallback,
        };
    }

    /**
     * Tìm kiếm bổ sung các model nền tảng (Samsung S24 Ultra, A55, OPPO Reno12, iPhone X/XR/XS Max/11/13/17...) qua /ajax/search.
     *
     * @param  array<string, array<string, mixed>>  $candidates
     * @param  array<string, bool>  $seenCanonical
     */
    private function appendMissingCoreModels(array &$candidates, array &$seenCanonical, ?callable $log = null): void
    {
        $targets = [
            'samsung-galaxy-s24-ultra' => ['query' => 'Samsung Galaxy S24 Ultra', 'brand' => 'Samsung'],
            'samsung-galaxy-a55' => ['query' => 'Samsung Galaxy A55', 'brand' => 'Samsung'],
            'oppo-reno12' => ['query' => 'OPPO Reno12', 'brand' => 'OPPO'],
            'iphone-17-pro-max' => ['query' => 'iPhone 17 Pro Max', 'brand' => 'Apple'],
            'iphone-17-pro' => ['query' => 'iPhone 17 Pro', 'brand' => 'Apple'],
            'iphone-17-air' => ['query' => 'iPhone Air', 'brand' => 'Apple'],
            'iphone-17' => ['query' => 'iPhone 17', 'brand' => 'Apple'],
            'iphone-x' => ['query' => 'iPhone X cũ', 'brand' => 'Apple'],
            'iphone-xr' => ['query' => 'iPhone XR cũ', 'brand' => 'Apple'],
            'iphone-xs-max' => ['query' => 'iPhone XS Max', 'brand' => 'Apple'],
            'iphone-11-pro' => ['query' => 'iPhone 11 Pro', 'brand' => 'Apple'],
            'iphone-11-pro-max' => ['query' => 'iPhone 11 Pro Max', 'brand' => 'Apple'],
            'iphone-13-pro' => ['query' => 'iPhone 13 Pro', 'brand' => 'Apple'],
        ];

        $missing = array_filter($targets, fn ($_, $canon) => ! isset($seenCanonical[$canon]), ARRAY_FILTER_USE_BOTH);
        if ($missing === []) {
            return;
        }

        $cookie = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mc_search_cookie.txt';
        @unlink($cookie);

        $ch = curl_init('https://mobilecity.vn/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $cookie,
            CURLOPT_COOKIEFILE => $cookie,
            CURLOPT_ENCODING => '',
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0.0.0 Safari/537.36',
        ]);
        $home = (string) curl_exec($ch);
        curl_close($ch);

        if (! preg_match('/<meta name="csrf-token" content="([^"]+)"/i', $home, $cm)) {
            return;
        }
        $csrf = $cm[1];
        $found = 0;

        foreach ($missing as $canon => $cfg) {
            $ch = curl_init('https://mobilecity.vn/ajax/search');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query(['keyword' => $cfg['query']]),
                CURLOPT_COOKIEFILE => $cookie,
                CURLOPT_ENCODING => '',
                CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => [
                    'X-CSRF-TOKEN: '.$csrf,
                    'X-Requested-With: XMLHttpRequest',
                    'Referer: https://mobilecity.vn/',
                    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0.0.0 Safari/537.36',
                ],
            ]);
            $res = (string) curl_exec($ch);
            curl_close($ch);

            $json = json_decode($res, true);
            $rows = $json['data'] ?? [];
            if (! is_array($rows)) {
                continue;
            }

            foreach ($rows as $r) {
                $url = (string) ($r['url'] ?? '');
                $name = (string) ($r['name'] ?? '');
                $price = (float) preg_replace('/\D/', '', (string) ($r['price'] ?? '0'));

                if (! str_contains($url, '/dien-thoai/') && ! str_contains($url, '/apple/') && ! str_contains($url, '/samsung/') && ! str_contains($url, '/oppo/')) {
                    continue;
                }
                if ($price < 1500000 || preg_match('/(sửa|thay|ép kính)/iu', $name)) {
                    continue;
                }

                $clean = $this->cleanDisplayName($name);
                $seenCanonical[$canon] = true;
                $candidates[$url] = [
                    'raw_name' => $name,
                    'clean_name' => $clean,
                    'canonical' => $canon,
                    'url' => $url,
                    'brand' => $cfg['brand'],
                    'list_thumb' => $r['image'] ?? null,
                    'list_price' => $price,
                ];
                $found++;
                break;
            }
        }

        @unlink($cookie);
        $log && $log("• MobileCity /ajax/search bổ sung  : tìm thấy {$found} mẫu cốt lõi");
    }

    private function canonicalSlug(string $raw): string
    {
        $clean = $this->cleanDisplayName($raw);
        $slug = Str::slug($clean);
        $slug = preg_replace('/-(?:chinh-hang|vn-a|viet-nam|cu-dep-nhu-moi|cu|cpo-quoc-te|nhat-ban|ban-quoc-te|5g)\b/i', '', $slug);

        return trim((string) preg_replace('/-+/', '-', (string) $slug), '-');
    }
}
