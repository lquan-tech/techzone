<?php

namespace App\Services\Catalog;

use Illuminate\Support\Str;

class PhongVuCatalogImporter
{
    private const DISCOVERY_URL = 'https://discovery.tekoapis.com/api/v2/search-skus-v2';

    /**
     * Danh sách danh mục nguồn trên PhongVu.vn.
     * Thứ tự ưu tiên: Gaming -> Đồ họa -> Văn phòng để tránh gắn nhầm máy Gaming thành Văn phòng.
     *
     * @var array<int, array{pv_slug: string, category: string, demand: string, type: string, pages: int, limit: int}>
     */
    private const SOURCES = [
        ['pv_slug' => '/c/laptop-gaming', 'category' => 'laptop-gaming', 'demand' => 'Gaming', 'type' => 'laptop', 'pages' => 2, 'limit' => 45],
        ['pv_slug' => '/c/laptop-do-hoa', 'category' => 'laptop-do-hoa', 'demand' => 'Đồ hoạ', 'type' => 'laptop', 'pages' => 1, 'limit' => 25],
        ['pv_slug' => '/c/laptop-van-phong', 'category' => 'laptop-van-phong', 'demand' => 'Văn phòng', 'type' => 'laptop', 'pages' => 2, 'limit' => 45],
        ['pv_slug' => '/c/laptop-apple-macbook', 'category' => 'macbook', 'demand' => 'Văn phòng - Đồ hoạ', 'type' => 'macbook', 'pages' => 2, 'limit' => 40],
        ['pv_slug' => '/c/pc-gaming', 'category' => 'pc-man-hinh', 'demand' => 'PC Gaming', 'type' => 'pc', 'pages' => 2, 'limit' => 45],
        ['pv_slug' => '/c/pc-do-hoa', 'category' => 'pc-man-hinh', 'demand' => 'PC Đồ hoạ', 'type' => 'pc', 'pages' => 1, 'limit' => 20],
        ['pv_slug' => '/c/pc-van-phong', 'category' => 'pc-man-hinh', 'demand' => 'PC Văn phòng', 'type' => 'pc', 'pages' => 1, 'limit' => 25],
        ['pv_slug' => '/c/man-hinh-may-tinh', 'category' => 'pc-man-hinh', 'demand' => 'Màn hình', 'type' => 'monitor', 'pages' => 1, 'limit' => 25],
    ];

    public function __construct(
        private readonly ExternalCatalogSyncService $sync,
    ) {}

    /**
     * @return array{imported: int, skipped: int, snapshot_count: int}
     */
    public function import(?int $scalePercent = null, ?callable $log = null): array
    {
        $this->sync->warmLookups();
        $scale = $scalePercent ? max(10, min(100, $scalePercent)) / 100 : 1.0;

        $candidates = [];
        $seenSkus = [];
        $seenSlugs = [];

        foreach (self::SOURCES as $source) {
            $targetLimit = max(1, (int) round($source['limit'] * $scale));
            $collected = 0;

            for ($page = 1; $page <= $source['pages']; $page++) {
                if ($collected >= $targetLimit) {
                    break;
                }

                $rows = $this->fetchListingPage($source['pv_slug'], $page);
                if ($rows === []) {
                    break;
                }

                foreach ($rows as $row) {
                    if ($collected >= $targetLimit) {
                        break;
                    }

                    $sku = (string) ($row['sku'] ?? '');
                    $name = trim((string) ($row['name'] ?? ''));
                    $canonical = trim((string) ($row['canonical'] ?? ''));
                    $latestPrice = (float) ($row['latestPrice'] ?? $row['price']['latestPrice'] ?? 0);

                    if ($sku === '' || $name === '' || $canonical === '' || $latestPrice < 500000) {
                        continue;
                    }

                    // Loại bỏ phụ kiện lẻ như giá treo màn hình, tay arm nếu lọt vào trang màn hình
                    if ($source['type'] === 'monitor' && preg_match('/(giá treo|khung treo|tay nâng|chân đế|arm\b|cáp\b)/iu', $name)) {
                        continue;
                    }

                    $baseSlug = Str::slug($name);
                    if ($baseSlug === '' || isset($seenSkus[$sku]) || isset($seenSlugs[$baseSlug])) {
                        continue;
                    }

                    $seenSkus[$sku] = true;
                    $seenSlugs[$baseSlug] = true;
                    $categorySlug = $this->resolveTargetCategory($source, $name, $row['brandName'] ?? '');

                    $candidates[$sku] = [
                        'sku' => $sku,
                        'name' => $name,
                        'canonical' => $canonical,
                        'detail_url' => 'https://phongvu.vn/'.ltrim($canonical, '/'),
                        'image_url' => (string) ($row['imageUrl'] ?? ''),
                        'brand' => (string) ($row['brandName'] ?? $row['brand']['name'] ?? 'Khác'),
                        'latest_price' => $latestPrice,
                        'retail_price' => (float) ($row['supplierRetailPrice'] ?? $row['price']['supplierRetailPrice'] ?? $latestPrice),
                        'stock' => min(45, max(3, (int) ($row['totalAvailable'] ?? $row['stockQuantity'] ?? 15))),
                        'category_slug' => $categorySlug,
                        'demand' => $source['demand'],
                        'type' => $categorySlug === 'macbook' ? 'macbook' : $source['type'],
                    ];
                    $collected++;
                }
            }

            $log && $log(sprintf('• PhongVu %-26s: chọn %d sản phẩm', $source['pv_slug'], $collected));
        }

        $log && $log('⏳ Đang tải thông số chi tiết & gallery của '.count($candidates).' sản phẩm từ PhongVu...');

        $detailUrls = [];
        foreach ($candidates as $sku => $c) {
            $detailUrls[$sku] = $c['detail_url'];
        }

        $detailHtmlMap = $this->sync->fetchBatch($detailUrls, ['Referer: https://phongvu.vn/'], 8, 25);

        $parsedMap = [];
        $urlGroups = [];
        $skipped = 0;

        foreach ($candidates as $sku => $card) {
            $html = $detailHtmlMap[$sku] ?? '';
            $parsed = $this->parseDetail($html, $card);

            if ($parsed === null) {
                $skipped++;

                continue;
            }

            $slug = $parsed['payload']['slug'];
            $parsedMap[$sku] = $parsed;
            $urlGroups[$slug] = $parsed['remote_images'];
        }

        $log && $log('⏳ Đang tải song song bộ ảnh thật WebP cho '.count($urlGroups).' sản phẩm PhongVu...');
        $galleriesBySlug = $this->sync->downloadGalleriesBatch($urlGroups, 'pv', ['Referer: https://phongvu.vn/'], 3, 16);

        $snapshotItems = [];
        $imported = 0;

        foreach ($parsedMap as $sku => $parsed) {
            $item = $parsed['payload'];
            $localImages = $galleriesBySlug[$item['slug']] ?? [];

            if ($localImages === []) {
                $skipped++;

                continue;
            }

            $item['images'] = $localImages;

            $product = $this->sync->upsertProduct($item);
            if ($product) {
                $snapshotItems[] = $item;
                $imported++;
                $log && $log("  ✓ [{$item['category_slug']}] {$product->name} (".count($localImages).' ảnh)');
            } else {
                $skipped++;
            }
        }

        $this->sync->saveSnapshot('phongvu_catalog.json', $snapshotItems);

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'snapshot_count' => count($snapshotItems),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchListingPage(string $pvSlug, int $page): array
    {
        $payload = json_encode([
            'terminalId' => 4,
            'terminalCode' => 'phongvu',
            'slug' => $pvSlug,
            'page' => $page,
            'pageSize' => 40,
            'filter' => (object) [],
        ]);

        $ch = curl_init(self::DISCOVERY_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Origin: https://phongvu.vn',
                'Referer: https://phongvu.vn/',
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            ],
        ]);
        $res = (string) curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($code !== 200 || $res === '') {
            return [];
        }

        $json = json_decode($res, true);

        return is_array($json['data']['products'] ?? null) ? $json['data']['products'] : [];
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private function resolveTargetCategory(array $source, string $name, string $brand): string
    {
        $lower = mb_strtolower($name);
        if (str_contains($lower, 'macbook') || (mb_strtolower($brand) === 'apple' && $source['type'] === 'laptop')) {
            return 'macbook';
        }

        return $source['category'];
    }

    /**
     * @param  array<string, mixed>  $card
     * @return ?array{remote_images: array<int, string>, payload: array<string, mixed>}
     */
    private function parseDetail(string $html, array $card): ?array
    {
        $rawAttrs = [];
        $gallery = [];
        $shortDesc = '';
        $warranty = match ($card['type']) {
            'macbook' => 12,
            'pc' => 36,
            default => 24,
        };

        if ($html !== '' && preg_match('/<script id="__NEXT_DATA__" type="application\/json">(.*?)<\/script>/is', $html, $nm)) {
            $json = json_decode($nm[1], true);
            $pd = $json['props']['pageProps']['serverProduct']['product']['productDetail'] ?? [];

            foreach ($pd['images'] ?? [] as $img) {
                $u = trim((string) ($img['url'] ?? ''));
                if ($u !== '') {
                    $gallery[] = $u;
                }
            }

            foreach ($pd['attributeGroups'] ?? [] as $ag) {
                $k = trim((string) ($ag['name'] ?? ''));
                $v = str_replace(['™', '®'], '', (string) ($ag['value'] ?? ''));
                $v = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br/>', '<br>', '<br />'], ', ', $v)), ENT_QUOTES, 'UTF-8')));
                if ($k !== '' && $v !== '') {
                    $rawAttrs[Str::slug($k)] = $v;
                }
            }

            if (isset($pd['warranty']['months']) && (int) $pd['warranty']['months'] > 0) {
                $warranty = (int) $pd['warranty']['months'];
            } elseif (isset($rawAttrs['bao-hanh']) && preg_match('/(\d+)/', $rawAttrs['bao-hanh'], $wm)) {
                $warranty = (int) $wm[1];
            }

            $shortDesc = trim(strip_tags((string) ($pd['shortDescription'] ?? '')));
        }

        if ($card['image_url'] !== '' && ! in_array($card['image_url'], $gallery, true)) {
            array_unshift($gallery, $card['image_url']);
        }

        $gallery = array_values(array_unique(array_filter($gallery)));
        if ($gallery === []) {
            return null;
        }

        $specs = $this->buildStructuredSpecs($rawAttrs, $card);

        $latest = (float) $card['latest_price'];
        $retail = (float) $card['retail_price'];
        $price = $retail > $latest ? $retail : $latest;
        $salePrice = $retail > $latest ? $latest : null;

        $slug = Str::slug($card['name']);
        if (mb_strlen($slug) > 95) {
            $slug = substr($slug, 0, 86).'-'.strtolower($card['sku']);
        }

        if ($shortDesc === '') {
            $summaryParts = array_filter([
                $specs['CPU'] ?? null,
                $specs['RAM'] ?? null,
                $specs['Ổ cứng'] ?? null,
                $specs['Đồ hoạ'] ?? null,
                $specs['Màn hình'] ?? null,
                $specs['Kích thước'] ?? null,
                $specs['Độ phân giải'] ?? null,
            ]);
            $shortDesc = $summaryParts !== []
                ? implode(' · ', array_slice($summaryParts, 0, 5))
                : $card['name'].' chính hãng tại TECHZONE.';
        }

        return [
            'remote_images' => array_slice($gallery, 0, 4),
            'payload' => [
                'source' => 'phongvu',
                'category_slug' => $card['category_slug'],
                'brand' => $card['brand'],
                'name' => $card['name'],
                'slug' => $slug,
                'sku' => 'PV-'.$card['sku'],
                'short_description' => mb_substr($shortDesc, 0, 250),
                'price' => $price,
                'sale_price' => $salePrice,
                'stock' => $card['stock'],
                'warranty_months' => $warranty,
                'sold_count' => random_int(15, 220),
                'is_featured' => false,
                'specs' => $specs,
            ],
        ];
    }

    /**
     * Ánh xạ attributeGroups PhongVu (đã slug hóa key để chống lệch NFC/NFD) sang các trường specs chuẩn của TechZone.
     *
     * @param  array<string, string>  $raw
     * @param  array<string, mixed>  $card
     * @return array<string, string>
     */
    private function buildStructuredSpecs(array $raw, array $card): array
    {
        if ($card['type'] === 'monitor') {
            return array_filter([
                'Kích thước' => $raw['kich-thuoc'] ?? null,
                'Độ phân giải' => $raw['do-phan-giai'] ?? null,
                'Tần số' => $raw['tan-so-quet'] ?? null,
                'Tấm nền' => $raw['tam-nen'] ?? null,
                'Độ sáng' => $raw['do-sang'] ?? null,
                'Cổng' => $raw['ket-noi'] ?? null,
            ]);
        }

        if ($card['type'] === 'pc') {
            $demand = $raw['pc-segment'] ?? $raw['nhu-cau'] ?? $card['demand'];
            if (! str_contains(mb_strtolower($demand), mb_strtolower($card['demand']))) {
                $demand = $card['demand'].', '.$demand;
            }

            return array_filter([
                'Nhu cầu' => $demand,
                'CPU' => $raw['cpu'] ?? null,
                'Mainboard' => $raw['mainboard'] ?? null,
                'RAM' => $raw['ram'] ?? null,
                'Ổ cứng' => $raw['storage-ssdhdd'] ?? $raw['luu-tru'] ?? null,
                'Đồ hoạ' => $raw['vga'] ?? $raw['chip-do-hoa'] ?? null,
                'Cổng kết nối' => isset($raw['cong-ket-noi']) ? mb_substr($raw['cong-ket-noi'], 0, 120) : null,
                'HĐH' => $raw['he-dieu-hanh'] ?? null,
            ]);
        }

        // Laptop / MacBook
        $weight = $raw['khoi-luong'] ?? null;
        if (! $weight && isset($raw['kich-thuoc-khoi-luong'])) {
            if (preg_match('/([\d.,]+\s*kg)/i', $raw['kich-thuoc-khoi-luong'], $wm)) {
                $weight = $wm[1];
            } else {
                $weight = $raw['kich-thuoc-khoi-luong'];
            }
        }

        $ram = $raw['ram'] ?? null;
        if ($card['type'] === 'macbook' && $ram && ! str_contains(mb_strtolower($ram), 'unified')) {
            $ram .= ' Unified Memory';
        }

        return array_filter([
            'Nhu cầu' => $raw['nhu-cau'] ?? $card['demand'],
            'CPU' => $raw['cpu'] ?? null,
            'RAM' => $ram,
            'Ổ cứng' => $raw['luu-tru'] ?? null,
            'Màn hình' => $raw['man-hinh'] ?? null,
            'Đồ hoạ' => $raw['chip-do-hoa'] ?? ($card['type'] === 'macbook' ? 'Apple GPU' : null),
            'Pin' => $raw['pin'] ?? null,
            'Khối lượng' => $weight,
            'HĐH' => $raw['he-dieu-hanh'] ?? ($card['type'] === 'macbook' ? 'macOS' : 'Windows 11'),
        ]);
    }
}
