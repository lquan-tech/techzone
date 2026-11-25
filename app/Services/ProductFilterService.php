<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductFilterService
{
    /** @var array<string, list<string>> */
    private const CPU_SERIES_TOKENS = [
        'i3' => ['i3'],
        'i5' => ['i5'],
        'i7' => ['i7'],
        'i9' => ['i9'],
        'ultra' => ['Ultra'],
        'ryzen-3' => ['Ryzen%3'],
        'ryzen-5' => ['Ryzen%5'],
        'ryzen-7' => ['Ryzen%7'],
        'ryzen-9' => ['Ryzen%9'],
        'threadripper' => ['Threadripper'],
        'm1' => ['M1'],
        'm2' => ['M2'],
        'm3' => ['M3'],
        'm4' => ['M4'],
        'm5' => ['M5'],
        'm-pro-max' => ['Pro', 'Max'],
    ];

    /** @var array<string, string> */
    private const RAM_TYPES = [
        'ddr4' => 'DDR4',
        'ddr5' => 'DDR5',
        'lpddr5' => 'LPDDR5',
        'unified' => 'Unified',
    ];

    /** @var array<string, list<string>> */
    private const STORAGE_PATTERNS = [
        '64gb' => ['64GB'],
        '128gb' => ['128GB'],
        '240gb' => ['256GB', '240GB'],
        '256gb' => ['256GB', '240GB'],
        '512gb' => ['512GB'],
        '1tb' => ['1TB', '1024GB'],
        '2tb' => ['2TB'],
    ];

    /** @var array<string, list<string>> */
    private const PHONE_CHIP_PATTERNS = [
        'a20' => ['A20'],
        'a19' => ['A19'],
        'a18-pro' => ['A18 Pro'],
        'a17' => ['A17'],
        'a17-pro' => ['A17'],
        'a16' => ['A16'],
        'a15' => ['A15'],
        'a14' => ['A14'],
        'a13' => ['A13'],
        'a11-a12' => ['A11', 'A12'],
        'snapdragon' => ['Snapdragon'],
        'dimensity' => ['Dimensity'],
        'exynos' => ['Exynos'],
    ];

    /** @var array<string, list<string>> */
    private const SCREEN_SIZE_PATTERNS = [
        'under-6' => ['5.', '6.0'],
        '6-6.7' => ['6.1', '6.2', '6.3', '6.4', '6.5', '6.6', '6.7'],
        'over-6.7' => ['6.8', '6.9', '7.', '8.'],
        '13-14' => ['13', '14'],
        '14' => ['14'],
        '15' => ['15'],
        '15-16' => ['15', '16'],
        '16' => ['16'],
        'over-16' => ['17', '27'],
    ];

    /** @var array<string, list<string>> */
    private const BATTERY_PATTERNS = [
        'under-4000' => ['2%mAh', '3%mAh'],
        '4000-5000' => ['4%mAh', '5000mAh', '5000 mAh'],
        'over-5000' => ['5%mAh', '6%mAh', '7%mAh', '8%mAh', '9%mAh'],
    ];

    /**
     * Áp dụng tất cả bộ lọc cấu hình, thương hiệu và khoảng giá vào query sản phẩm.
     */
    public function filter(Builder $query, Request $request, ?string $deviceType = null): Builder
    {
        $this->applyBrandFilter($query, $request);
        $this->applyPriceFilter($query, $request);

        $this->applyMultiOptionFilter($query, $request, 'demand', fn (Builder $w, string $val) => $this->applyDemandCriterion($w, $val));
        $this->applyMultiOptionFilter($query, $request, 'model', fn (Builder $w, string $val) => match ($val) {
            'air' => $this->orLikeColumns($w, ['name', 'short_description'], ['Air']),
            'pro' => $this->orLikeColumns($w, ['name', 'short_description'], ['Pro']),
            default => null,
        });
        $this->applyMultiOptionFilter($query, $request, 'cpu_brand', fn (Builder $w, string $val) => $this->applyCpuBrandCriterion($w, $val));
        $this->applyMultiOptionFilter($query, $request, 'cpu_series', fn (Builder $w, string $val) => $this->applyCpuSeriesCriterion($w, $val));
        $this->applyMultiOptionFilter($query, $request, 'ram_type', function (Builder $w, string $val) {
            if (isset(self::RAM_TYPES[$val])) {
                $this->orLikeColumns($w, ['specs->RAM', 'specs'], [self::RAM_TYPES[$val]]);
            }
        });
        $this->applyMultiOptionFilter($query, $request, 'ram_size', function (Builder $w, string $val) {
            $token = strtoupper($val);
            $this->orLikeColumns($w, ['specs->RAM', 'name', 'specs'], [$token]);
        });
        $this->applyMultiOptionFilter($query, $request, 'storage', function (Builder $w, string $val) {
            if (isset(self::STORAGE_PATTERNS[$val])) {
                $this->orLikeColumns($w, ['specs', 'name'], self::STORAGE_PATTERNS[$val]);
            }
        });
        $this->applyMultiOptionFilter($query, $request, 'vga', fn (Builder $w, string $val) => $this->applyVgaCriterion($w, $val));
        $this->applyMultiOptionFilter($query, $request, 'phone_chip', fn (Builder $w, string $val) => $this->applyPhoneChipCriterion($w, $val));
        $this->applyMultiOptionFilter($query, $request, 'screen_size', function (Builder $w, string $val) {
            if (isset(self::SCREEN_SIZE_PATTERNS[$val])) {
                $this->orLikeColumns($w, ['specs'], self::SCREEN_SIZE_PATTERNS[$val]);
            }
        });
        $this->applyMultiOptionFilter($query, $request, 'battery', function (Builder $w, string $val) {
            if (isset(self::BATTERY_PATTERNS[$val])) {
                $this->orLikeColumns($w, ['specs'], self::BATTERY_PATTERNS[$val]);
            }
        });

        return $query;
    }

    private function applyBrandFilter(Builder $query, Request $request): void
    {
        $brands = array_filter((array) $request->query('brand', []));
        if (empty($brands)) {
            return;
        }

        $query->where(function (Builder $subQ) use ($brands) {
            $subQ->whereHas('brand', fn ($bq) => $bq->whereIn('slug', $brands))
                ->orWhere(function ($nameQ) use ($brands) {
                    foreach ($brands as $b) {
                        $nameQ->orWhere('name', 'like', "%{$b}%");
                    }
                });
        });
    }

    private function applyPriceFilter(Builder $query, Request $request): void
    {
        $priceExpression = 'CAST(COALESCE(NULLIF(sale_price, 0), price) AS DECIMAL(12, 2))';
        $minPrice = $request->query('price_min');
        $maxPrice = $request->query('price_max');
        $range = $request->query('price');

        if ($range && ! ($minPrice !== null || $maxPrice !== null)) {
            [$min, $max] = array_pad(explode('-', $range, 2), 2, null);
            $minPrice = is_numeric($min) ? (float) $min : null;
            $maxPrice = is_numeric($max) ? (float) $max : null;
        }

        if (is_numeric($minPrice) && (float) $minPrice > 0) {
            $query->whereRaw("$priceExpression >= ?", [(float) $minPrice]);
        }
        if (is_numeric($maxPrice) && (float) $maxPrice > 0) {
            $query->whereRaw("$priceExpression <= ?", [(float) $maxPrice]);
        }
    }

    private function applyMultiOptionFilter(Builder $query, Request $request, string $param, callable $applyOption): void
    {
        $values = array_filter((array) $request->query($param, []));
        if (empty($values)) {
            return;
        }

        $query->where(function (Builder $q) use ($values, $applyOption) {
            foreach ($values as $value) {
                $q->orWhere(fn (Builder $w) => $applyOption($w, (string) $value));
            }
        });
    }

    /**
     * @param  list<string>  $columns
     * @param  list<string>  $tokens
     */
    private function orLikeColumns(Builder $query, array $columns, array $tokens): void
    {
        foreach ($columns as $col) {
            foreach ($tokens as $token) {
                $query->orWhere($col, 'like', "%{$token}%");
            }
        }
    }

    private function applyDemandCriterion(Builder $w, string $demand): void
    {
        match ($demand) {
            'pc-gaming', 'gaming' => $w->where(function ($sub) {
                $this->orLikeColumns($sub, ['name', 'short_description', 'specs'], ['Gaming']);
                $sub->orWhere('specs', 'like', '%RTX%')
                    ->orWhereHas('category', fn ($cq) => $cq->where('slug', 'like', '%gaming%'));
            }),
            'pc-do-hoa', 'do-hoa' => $w->where(function ($sub) {
                $this->orLikeColumns($sub, ['name', 'short_description', 'specs'], ['Đồ hoạ', 'Đồ họa']);
                $sub->orWhere('specs', 'like', '%OLED%')
                    ->orWhere('specs', 'like', '%RTX%')
                    ->orWhereHas('category', fn ($cq) => $cq->where('slug', 'like', '%do-hoa%'));
            }),
            'pc-van-phong', 'van-phong' => $w->where(function ($sub) {
                $this->orLikeColumns($sub, ['name', 'short_description', 'specs'], ['Văn phòng']);
                $sub->orWhere('name', 'like', '%Office%')
                    ->orWhere('short_description', 'like', '%học tập%')
                    ->orWhereHas('category', fn ($cq) => $cq->where('slug', 'like', '%van-phong%'));
            }),
            'pc-ai', 'ai' => $w->where(function ($sub) {
                $this->orLikeColumns($sub, ['name', 'short_description'], ['AI']);
                $this->orLikeColumns($sub, ['specs'], ['Threadripper', 'Ultra']);
            }),
            'pc-gia-lap', 'gia-lap' => $w->where(function ($sub) {
                $this->orLikeColumns($sub, ['name', 'short_description'], ['Giả lập']);
                $this->orLikeColumns($sub, ['specs'], ['Threadripper', '64GB', '32GB']);
            }),
            'pc-mini', 'mini' => $w->where(function ($sub) {
                $this->orLikeColumns($sub, ['name'], ['Mini', 'NUC']);
                $sub->orWhere('short_description', 'like', '%mini%');
            }),
            'mong-nhe' => $w->where(function ($sub) {
                $sub->orWhere('short_description', 'like', '%mỏng nhẹ%');
                $this->orLikeColumns($sub, ['name'], ['Slim', 'Air', 'XPS']);
            }),
            'chup-anh' => $w->orWhere('short_description', 'like', '%camera%')
                ->orWhere('specs', 'like', '%48MP%')
                ->orWhere('name', 'like', '%Pro Max%'),
            'pin-trau' => $w->orWhere('short_description', 'like', '%pin%')
                ->orWhere('specs', 'like', '%5000mAh%')
                ->orWhere('specs', 'like', '%4685mAh%'),
            'cao-cap' => $w->orWhere('price', '>=', 25000000)
                ->orWhere('name', 'like', '%Pro Max%')
                ->orWhere('name', 'like', '%Ultra%'),
            'pho-thong' => $w->where('price', '<=', 15000000),
            'lap-trinh' => $w->where(function ($sub) {
                $this->orLikeColumns($sub, ['short_description'], ['lập trình', 'đồ hoạ']);
                $this->orLikeColumns($sub, ['specs'], ['Pro', '16GB', '24GB']);
            }),
            default => null,
        };
    }

    private function applyCpuBrandCriterion(Builder $w, string $brand): void
    {
        match ($brand) {
            'intel' => $w->where(function ($sub) {
                $sub->orWhere('specs->CPU', 'like', '%Intel%');
                $this->orLikeColumns($sub, ['name'], ['Intel', 'i3', 'i5', 'i7', 'i9', 'Ultra']);
            }),
            'amd' => $w->where(function ($sub) {
                $this->orLikeColumns($sub, ['specs->CPU'], ['AMD', 'Ryzen', 'Threadripper']);
                $sub->orWhere('name', 'like', '%Ryzen%');
            }),
            'apple' => $w->orWhere('specs->CPU', 'like', '%Apple M%')
                ->orWhere('specs->Chip', 'like', '%Apple%')
                ->orWhere('name', 'like', '%MacBook%')
                ->orWhere('name', 'like', '%iPhone%'),
            default => null,
        };
    }

    private function applyCpuSeriesCriterion(Builder $w, string $series): void
    {
        if ($series === 'm-series') {
            $w->orWhere('specs->CPU', 'like', '%Apple M%');
            $this->orLikeColumns($w, ['name'], ['M2', 'M3', 'M4', 'M5']);

            return;
        }

        if (isset(self::CPU_SERIES_TOKENS[$series])) {
            $this->orLikeColumns($w, ['specs->CPU', 'name'], self::CPU_SERIES_TOKENS[$series]);
        }
    }

    private function applyVgaCriterion(Builder $w, string $vga): void
    {
        if (preg_match('/^rtx-(\d{4})$/', $vga, $m)) {
            $this->orLikeColumns($w, ['specs', 'name'], ["RTX%{$m[1]}"]);

            return;
        }

        if ($vga === 'onboard') {
            $this->orLikeColumns($w, ['specs'], ['Iris', 'UHD', 'Arc', 'Radeon', 'GPU', 'tích hợp']);
        }
    }

    private function applyPhoneChipCriterion(Builder $w, string $chip): void
    {
        // Giữ tách biệt A18 tiêu chuẩn khỏi biến thể A18 Pro
        if ($chip === 'a18') {
            $w->where('specs', 'like', '%A18%')
                ->where('specs', 'not like', '%A18 Pro%');

            return;
        }

        if (isset(self::PHONE_CHIP_PATTERNS[$chip])) {
            $this->orLikeColumns($w, ['specs'], self::PHONE_CHIP_PATTERNS[$chip]);
        }
    }

    /**
     * Lấy danh sách các nhóm cấu hình lọc hiển thị cho từng loại thiết bị (PC, Laptop, Điện thoại).
     */
    public function getFilterDefinitions(string $deviceType, ?Category $category = null): array
    {
        return match ($deviceType) {
            'pc' => [
                [
                    'key' => 'demand',
                    'label' => 'Nhu cầu',
                    'options' => [
                        ['value' => 'pc-gaming', 'label' => 'PC Gaming'],
                        ['value' => 'pc-do-hoa', 'label' => 'PC Đồ Họa'],
                        ['value' => 'pc-gia-lap', 'label' => 'PC Giả Lập'],
                        ['value' => 'pc-ai', 'label' => 'PC AI'],
                        ['value' => 'pc-mini', 'label' => 'PC Mini'],
                        ['value' => 'pc-van-phong', 'label' => 'PC Văn Phòng'],
                    ],
                ],
                [
                    'key' => 'brand',
                    'label' => 'Hãng',
                    'options' => [
                        ['value' => 'phong-vu', 'label' => 'PC Phong Vũ'],
                        ['value' => 'pc-star', 'label' => 'PC STAR'],
                        ['value' => 'asrock', 'label' => 'PC ASROCK'],
                        ['value' => 'asus', 'label' => 'PC ASUS'],
                        ['value' => 'msi', 'label' => 'PC MSI'],
                        ['value' => 'gigabyte', 'label' => 'PC GIGABYTE'],
                        ['value' => 'dell', 'label' => 'PC Dell'],
                        ['value' => 'hp', 'label' => 'PC HP'],
                    ],
                ],
                [
                    'key' => 'cpu_brand',
                    'label' => 'CPU',
                    'options' => [
                        ['value' => 'intel', 'label' => 'INTEL'],
                        ['value' => 'amd', 'label' => 'AMD'],
                    ],
                ],
                [
                    'key' => 'cpu_series',
                    'label' => 'Dòng CPU',
                    'options' => [
                        ['value' => 'i3', 'label' => 'Core i3'],
                        ['value' => 'i5', 'label' => 'Core i5'],
                        ['value' => 'i7', 'label' => 'Core i7'],
                        ['value' => 'i9', 'label' => 'Core i9'],
                        ['value' => 'ultra', 'label' => 'Core Ultra'],
                        ['value' => 'ryzen-3', 'label' => 'Ryzen 3'],
                        ['value' => 'ryzen-5', 'label' => 'Ryzen 5'],
                        ['value' => 'ryzen-7', 'label' => 'Ryzen 7'],
                        ['value' => 'ryzen-9', 'label' => 'Ryzen 9'],
                        ['value' => 'threadripper', 'label' => 'Threadripper'],
                    ],
                ],
                [
                    'key' => 'ram_type',
                    'label' => 'RAM',
                    'options' => [
                        ['value' => 'ddr4', 'label' => 'DDR4'],
                        ['value' => 'ddr5', 'label' => 'DDR5'],
                    ],
                ],
                [
                    'key' => 'ram_size',
                    'label' => 'Dung lượng RAM',
                    'options' => [
                        ['value' => '8gb', 'label' => '8GB RAM'],
                        ['value' => '16gb', 'label' => '16GB RAM'],
                        ['value' => '32gb', 'label' => '32GB RAM'],
                        ['value' => '64gb', 'label' => '64GB RAM'],
                    ],
                ],
                [
                    'key' => 'storage',
                    'label' => 'Dung lượng SSD',
                    'options' => [
                        ['value' => '128gb', 'label' => '128GB'],
                        ['value' => '240gb', 'label' => '240GB / 256GB'],
                        ['value' => '512gb', 'label' => '512GB'],
                        ['value' => '1tb', 'label' => '1TB SSD'],
                        ['value' => '2tb', 'label' => '2TB SSD'],
                    ],
                ],
                [
                    'key' => 'vga',
                    'label' => 'Card đồ hoạ',
                    'options' => [
                        ['value' => 'rtx-3050', 'label' => 'RTX 3050'],
                        ['value' => 'rtx-3060', 'label' => 'RTX 3060'],
                        ['value' => 'rtx-4060', 'label' => 'RTX 4060'],
                        ['value' => 'rtx-4070', 'label' => 'RTX 4070'],
                        ['value' => 'rtx-5060', 'label' => 'RTX 5060 / 5060Ti'],
                        ['value' => 'rtx-4080', 'label' => 'RTX 4080'],
                        ['value' => 'rtx-4090', 'label' => 'RTX 4090'],
                        ['value' => 'onboard', 'label' => 'Card Onboard'],
                    ],
                ],
            ],

            'laptop' => [
                [
                    'key' => 'demand',
                    'label' => 'Nhu cầu',
                    'options' => [
                        ['value' => 'gaming', 'label' => 'Laptop Gaming'],
                        ['value' => 'van-phong', 'label' => 'Laptop Văn phòng'],
                        ['value' => 'do-hoa', 'label' => 'Laptop Đồ hoạ'],
                        ['value' => 'mong-nhe', 'label' => 'Mỏng nhẹ cao cấp'],
                    ],
                ],
                [
                    'key' => 'brand',
                    'label' => 'Hãng',
                    'options' => [
                        ['value' => 'dell', 'label' => 'Dell'],
                        ['value' => 'asus', 'label' => 'ASUS'],
                        ['value' => 'apple', 'label' => 'Apple (MacBook)'],
                        ['value' => 'acer', 'label' => 'Acer'],
                        ['value' => 'lenovo', 'label' => 'Lenovo'],
                        ['value' => 'hp', 'label' => 'HP'],
                        ['value' => 'msi', 'label' => 'MSI'],
                    ],
                ],
                [
                    'key' => 'cpu_brand',
                    'label' => 'CPU',
                    'options' => [
                        ['value' => 'intel', 'label' => 'INTEL'],
                        ['value' => 'amd', 'label' => 'AMD'],
                        ['value' => 'apple', 'label' => 'APPLE (M-Series)'],
                    ],
                ],
                [
                    'key' => 'cpu_series',
                    'label' => 'Dòng CPU',
                    'options' => [
                        ['value' => 'i3', 'label' => 'Core i3'],
                        ['value' => 'i5', 'label' => 'Core i5'],
                        ['value' => 'i7', 'label' => 'Core i7'],
                        ['value' => 'i9', 'label' => 'Core i9'],
                        ['value' => 'ultra', 'label' => 'Core Ultra'],
                        ['value' => 'ryzen-5', 'label' => 'Ryzen 5'],
                        ['value' => 'ryzen-7', 'label' => 'Ryzen 7'],
                        ['value' => 'm-series', 'label' => 'Apple M2/M3/M4'],
                    ],
                ],
                [
                    'key' => 'ram_size',
                    'label' => 'Dung lượng RAM',
                    'options' => [
                        ['value' => '8gb', 'label' => '8GB RAM'],
                        ['value' => '16gb', 'label' => '16GB RAM'],
                        ['value' => '32gb', 'label' => '32GB RAM'],
                    ],
                ],
                [
                    'key' => 'ram_type',
                    'label' => 'Chuẩn RAM',
                    'options' => [
                        ['value' => 'ddr4', 'label' => 'DDR4'],
                        ['value' => 'ddr5', 'label' => 'DDR5'],
                        ['value' => 'lpddr5', 'label' => 'LPDDR5'],
                        ['value' => 'unified', 'label' => 'Unified Memory'],
                    ],
                ],
                [
                    'key' => 'storage',
                    'label' => 'Dung lượng SSD',
                    'options' => [
                        ['value' => '256gb', 'label' => '256GB'],
                        ['value' => '512gb', 'label' => '512GB'],
                        ['value' => '1tb', 'label' => '1TB SSD'],
                    ],
                ],
                [
                    'key' => 'vga',
                    'label' => 'Card đồ hoạ',
                    'options' => [
                        ['value' => 'rtx-4050', 'label' => 'RTX 4050'],
                        ['value' => 'rtx-4060', 'label' => 'RTX 4060'],
                        ['value' => 'rtx-4070', 'label' => 'RTX 4070'],
                        ['value' => 'rtx-5050', 'label' => 'RTX 5050'],
                        ['value' => 'rtx-5060', 'label' => 'RTX 5060'],
                        ['value' => 'rtx-5070', 'label' => 'RTX 5070'],
                        ['value' => 'onboard', 'label' => 'Card Onboard (Iris / Radeon / Apple GPU)'],
                    ],
                ],
                [
                    'key' => 'screen_size',
                    'label' => 'Màn hình',
                    'options' => [
                        ['value' => '13-14', 'label' => '13 – 14 inch'],
                        ['value' => '15-16', 'label' => '15 – 16 inch'],
                    ],
                ],
            ],

            'macbook' => [
                [
                    'key' => 'model',
                    'label' => 'Dòng MacBook',
                    'options' => [
                        ['value' => 'air', 'label' => 'MacBook Air'],
                        ['value' => 'pro', 'label' => 'MacBook Pro'],
                    ],
                ],
                [
                    'key' => 'cpu_series',
                    'label' => 'Chip Apple Silicon',
                    'options' => [
                        ['value' => 'm2', 'label' => 'Apple M2'],
                        ['value' => 'm3', 'label' => 'Apple M3'],
                        ['value' => 'm4', 'label' => 'Apple M4'],
                        ['value' => 'm5', 'label' => 'Apple M5'],
                        ['value' => 'm-pro-max', 'label' => 'M4 Pro / Max'],
                    ],
                ],
                [
                    'key' => 'ram_size',
                    'label' => 'Bộ nhớ RAM (Unified)',
                    'options' => [
                        ['value' => '8gb', 'label' => '8GB RAM'],
                        ['value' => '16gb', 'label' => '16GB RAM'],
                        ['value' => '24gb', 'label' => '24GB RAM'],
                        ['value' => '36gb', 'label' => '36GB RAM'],
                    ],
                ],
                [
                    'key' => 'storage',
                    'label' => 'Dung lượng SSD',
                    'options' => [
                        ['value' => '256gb', 'label' => '256GB SSD'],
                        ['value' => '512gb', 'label' => '512GB SSD'],
                        ['value' => '1tb', 'label' => '1TB SSD'],
                    ],
                ],
                [
                    'key' => 'screen_size',
                    'label' => 'Kích thước màn hình',
                    'options' => [
                        ['value' => '13-14', 'label' => '13.6 inch'],
                        ['value' => '14', 'label' => '14.2 inch'],
                        ['value' => '15', 'label' => '15.3 inch'],
                        ['value' => '16', 'label' => '16.2 inch'],
                    ],
                ],
                [
                    'key' => 'demand',
                    'label' => 'Nhu cầu sử dụng',
                    'options' => [
                        ['value' => 'van-phong', 'label' => 'Văn phòng - Mỏng nhẹ'],
                        ['value' => 'lap-trinh', 'label' => 'Lập trình - Kỹ thuật'],
                        ['value' => 'do-hoa', 'label' => 'Đồ hoạ - Studio'],
                    ],
                ],
            ],

            'phone' => [
                [
                    'key' => 'brand',
                    'label' => 'Hãng',
                    'options' => [
                        ['value' => 'apple', 'label' => 'iPhone (Apple)'],
                        ['value' => 'samsung', 'label' => 'Samsung'],
                        ['value' => 'xiaomi', 'label' => 'Xiaomi'],
                        ['value' => 'oppo', 'label' => 'OPPO'],
                        ['value' => 'vivo', 'label' => 'vivo / iQOO'],
                        ['value' => 'realme', 'label' => 'realme'],
                        ['value' => 'google', 'label' => 'Google Pixel'],
                    ],
                ],
                [
                    'key' => 'demand',
                    'label' => 'Nhu cầu',
                    'options' => [
                        ['value' => 'chup-anh', 'label' => 'Chụp ảnh sắc nét'],
                        ['value' => 'gaming', 'label' => 'Chơi game mượt mà'],
                        ['value' => 'pin-trau', 'label' => 'Pin trâu dùng lâu'],
                        ['value' => 'cao-cap', 'label' => 'Cao cấp sang trọng'],
                        ['value' => 'pho-thong', 'label' => 'Giá rẻ phổ thông'],
                    ],
                ],
                [
                    'key' => 'storage',
                    'label' => 'Bộ nhớ trong (ROM)',
                    'options' => [
                        ['value' => '64gb', 'label' => '64GB'],
                        ['value' => '128gb', 'label' => '128GB'],
                        ['value' => '256gb', 'label' => '256GB'],
                        ['value' => '512gb', 'label' => '512GB'],
                        ['value' => '1tb', 'label' => '1TB'],
                        ['value' => '2tb', 'label' => '2TB'],
                    ],
                ],
                [
                    'key' => 'ram_size',
                    'label' => 'Dung lượng RAM',
                    'options' => [
                        ['value' => '3gb', 'label' => '3GB RAM'],
                        ['value' => '4gb', 'label' => '4GB RAM'],
                        ['value' => '6gb', 'label' => '6GB RAM'],
                        ['value' => '8gb', 'label' => '8GB RAM'],
                        ['value' => '10gb', 'label' => '10GB RAM'],
                        ['value' => '12gb', 'label' => '12GB RAM'],
                        ['value' => '16gb', 'label' => '16GB RAM'],
                    ],
                ],
                [
                    'key' => 'phone_chip',
                    'label' => 'Chip xử lý',
                    'options' => [
                        ['value' => 'a20', 'label' => 'Apple A20 / A20 Pro'],
                        ['value' => 'a19', 'label' => 'Apple A19 / A19 Pro'],
                        ['value' => 'a18-pro', 'label' => 'Apple A18 Pro'],
                        ['value' => 'a18', 'label' => 'Apple A18'],
                        ['value' => 'a17-pro', 'label' => 'Apple A17 Pro'],
                        ['value' => 'a16', 'label' => 'Apple A16 Bionic'],
                        ['value' => 'a15', 'label' => 'Apple A15 Bionic'],
                        ['value' => 'a14', 'label' => 'Apple A14 Bionic'],
                        ['value' => 'a13', 'label' => 'Apple A13 Bionic'],
                        ['value' => 'a11-a12', 'label' => 'Apple A11 / A12 Bionic'],
                        ['value' => 'snapdragon', 'label' => 'Snapdragon (Qualcomm)'],
                        ['value' => 'dimensity', 'label' => 'MediaTek Dimensity'],
                        ['value' => 'exynos', 'label' => 'Samsung Exynos'],
                    ],
                ],
                [
                    'key' => 'screen_size',
                    'label' => 'Màn hình',
                    'options' => [
                        ['value' => 'under-6', 'label' => 'Dưới 6.1 inch'],
                        ['value' => '6-6.7', 'label' => '6.1 – 6.7 inch'],
                        ['value' => 'over-6.7', 'label' => 'Trên 6.7 inch'],
                    ],
                ],
                [
                    'key' => 'battery',
                    'label' => 'Dung lượng Pin',
                    'options' => [
                        ['value' => 'under-4000', 'label' => 'Dưới 4000 mAh'],
                        ['value' => '4000-5000', 'label' => '4000 – 5000 mAh'],
                        ['value' => 'over-5000', 'label' => 'Trên 5000 mAh'],
                    ],
                ],
            ],

            default => [],
        };
    }

    /**
     * Thu thập danh sách các tag/chip đang được lọc để hiển thị trên top bar có nút xóa.
     */
    public function getActiveFilterChips(Request $request, string $deviceType): array
    {
        $chips = [];
        $definitions = $this->getFilterDefinitions($deviceType);
        $queryParams = $request->query();

        // 1. Duyệt qua các nhóm cấu hình
        foreach ($definitions as $group) {
            $key = $group['key'];
            $selectedValues = (array) $request->query($key, []);
            if (empty($selectedValues)) {
                continue;
            }

            foreach ($selectedValues as $val) {
                $label = $val;
                foreach ($group['options'] as $opt) {
                    if ($opt['value'] === $val) {
                        $label = $opt['label'];
                        break;
                    }
                }

                // Xây dựng link xóa riêng cho chip này
                $newParams = $queryParams;
                if (is_array($newParams[$key] ?? null)) {
                    $newParams[$key] = array_values(array_filter($newParams[$key], fn ($v) => $v !== $val));
                    if (empty($newParams[$key])) {
                        unset($newParams[$key]);
                    }
                } else {
                    unset($newParams[$key]);
                }

                $chips[] = [
                    'key' => $key,
                    'value' => $val,
                    'label' => $label,
                    'url' => $request->url().(! empty($newParams) ? '?'.http_build_query($newParams) : ''),
                ];
            }
        }

        // 2. Chip cho khoảng giá
        $minPrice = $request->query('price_min');
        $maxPrice = $request->query('price_max');
        $range = $request->query('price');

        if ($minPrice || $maxPrice || $range) {
            $priceLabel = '';
            if ($minPrice && $maxPrice) {
                $priceLabel = number_format((float) $minPrice, 0, ',', '.').'đ – '.number_format((float) $maxPrice, 0, ',', '.').'đ';
            } elseif ($minPrice) {
                $priceLabel = 'Từ '.number_format((float) $minPrice, 0, ',', '.').'đ';
            } elseif ($maxPrice) {
                $priceLabel = 'Đến '.number_format((float) $maxPrice, 0, ',', '.').'đ';
            } elseif ($range) {
                [$min, $max] = array_pad(explode('-', $range, 2), 2, null);
                $priceLabel = number_format((float) $min, 0, ',', '.').'đ – '.number_format((float) $max, 0, ',', '.').'đ';
            }

            $newParams = $queryParams;
            unset($newParams['price_min'], $newParams['price_max'], $newParams['price']);

            $chips[] = [
                'key' => 'price',
                'value' => 'price',
                'label' => $priceLabel,
                'url' => $request->url().(! empty($newParams) ? '?'.http_build_query($newParams) : ''),
            ];
        }

        return $chips;
    }
}
