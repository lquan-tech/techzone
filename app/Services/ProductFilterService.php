<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductFilterService
{
    /**
     * Áp dụng tất cả bộ lọc cấu hình, thương hiệu và khoảng giá vào query sản phẩm.
     */
    public function filter(Builder $query, Request $request, ?string $deviceType = null): Builder
    {
        // 1. Lọc theo thương hiệu (brand)
        $brands = array_filter((array) $request->query('brand', []));
        if (! empty($brands)) {
            $query->where(function (Builder $subQ) use ($brands) {
                $subQ->whereHas('brand', fn ($bq) => $bq->whereIn('slug', $brands))
                     ->orWhere(function ($nameQ) use ($brands) {
                         foreach ($brands as $b) {
                             $nameQ->orWhere('name', 'like', "%{$b}%");
                         }
                     });
            });
        }

        // 2. Lọc theo khoảng giá (price_min, price_max hoặc price="min-max")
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

        // 3. Lọc theo Nhu cầu (demand)
        $demands = array_filter((array) $request->query('demand', []));
        if (! empty($demands)) {
            $query->where(function (Builder $q) use ($demands) {
                foreach ($demands as $demand) {
                    match ($demand) {
                        'pc-gaming', 'gaming' => $q->orWhere(function ($w) {
                            $w->where('name', 'like', '%Gaming%')
                              ->orWhere('short_description', 'like', '%gaming%')
                              ->orWhere('specs', 'like', '%Gaming%')
                              ->orWhere('specs', 'like', '%RTX%')
                              ->orWhereHas('category', fn ($cq) => $cq->where('slug', 'like', '%gaming%'));
                        }),
                        'pc-do-hoa', 'do-hoa' => $q->orWhere(function ($w) {
                            $w->where('name', 'like', '%Đồ hoạ%')
                              ->orWhere('name', 'like', '%Đồ họa%')
                              ->orWhere('short_description', 'like', '%đồ hoạ%')
                              ->orWhere('short_description', 'like', '%đồ họa%')
                              ->orWhere('specs', 'like', '%Đồ hoạ%')
                              ->orWhere('specs', 'like', '%Đồ họa%')
                              ->orWhere('specs', 'like', '%OLED%')
                              ->orWhere('specs', 'like', '%RTX%')
                              ->orWhereHas('category', fn ($cq) => $cq->where('slug', 'like', '%do-hoa%'));
                        }),
                        'pc-van-phong', 'van-phong' => $q->orWhere(function ($w) {
                            $w->where('name', 'like', '%Văn phòng%')
                              ->orWhere('name', 'like', '%Office%')
                              ->orWhere('short_description', 'like', '%văn phòng%')
                              ->orWhere('short_description', 'like', '%học tập%')
                              ->orWhere('specs', 'like', '%Văn phòng%')
                              ->orWhereHas('category', fn ($cq) => $cq->where('slug', 'like', '%van-phong%'));
                        }),
                        'pc-ai', 'ai' => $q->orWhere(function ($w) {
                            $w->where('name', 'like', '%AI%')
                              ->orWhere('short_description', 'like', '%AI%')
                              ->orWhere('specs', 'like', '%Threadripper%')
                              ->orWhere('specs', 'like', '%Ultra%');
                        }),
                        'pc-gia-lap', 'gia-lap' => $q->orWhere(function ($w) {
                            $w->where('name', 'like', '%Giả lập%')
                              ->orWhere('short_description', 'like', '%giả lập%')
                              ->orWhere('specs', 'like', '%Threadripper%')
                              ->orWhere('specs', 'like', '%64GB%')
                              ->orWhere('specs', 'like', '%32GB%');
                        }),
                        'pc-mini', 'mini' => $q->orWhere(function ($w) {
                            $w->where('name', 'like', '%Mini%')
                              ->orWhere('name', 'like', '%NUC%')
                              ->orWhere('short_description', 'like', '%mini%');
                        }),
                        'mong-nhe' => $q->orWhere(function ($w) {
                            $w->where('short_description', 'like', '%mỏng nhẹ%')
                              ->orWhere('name', 'like', '%Slim%')
                              ->orWhere('name', 'like', '%Air%')
                              ->orWhere('name', 'like', '%XPS%');
                        }),
                        'chup-anh' => $q->orWhere(function ($w) {
                            $w->where('short_description', 'like', '%camera%')
                              ->orWhere('specs', 'like', '%48MP%')
                              ->orWhere('name', 'like', '%Pro Max%');
                        }),
                        'pin-trau' => $q->orWhere(function ($w) {
                            $w->where('short_description', 'like', '%pin%')
                              ->orWhere('specs', 'like', '%5000mAh%')
                              ->orWhere('specs', 'like', '%4685mAh%');
                        }),
                        'cao-cap' => $q->orWhere(function ($w) {
                            $w->where('price', '>=', 25000000)
                              ->orWhere('name', 'like', '%Pro Max%')
                              ->orWhere('name', 'like', '%Ultra%');
                        }),
                        'pho-thong' => $q->orWhere(function ($w) {
                            $w->where('price', '<=', 15000000);
                        }),
                        'lap-trinh' => $q->orWhere(function ($w) {
                            $w->where('short_description', 'like', '%lập trình%')
                              ->orWhere('short_description', 'like', '%đồ hoạ%')
                              ->orWhere('specs', 'like', '%Pro%')
                              ->orWhere('specs', 'like', '%16GB%')
                              ->orWhere('specs', 'like', '%24GB%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 3b. Lọc theo Dòng MacBook (model)
        $models = array_filter((array) $request->query('model', []));
        if (! empty($models)) {
            $query->where(function (Builder $q) use ($models) {
                foreach ($models as $mod) {
                    match ($mod) {
                        'air' => $q->orWhere(function ($w) {
                            $w->where('name', 'like', '%Air%')->orWhere('short_description', 'like', '%Air%');
                        }),
                        'pro' => $q->orWhere(function ($w) {
                            $w->where('name', 'like', '%Pro%')->orWhere('short_description', 'like', '%Pro%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 4. Lọc theo Thương hiệu CPU (cpu_brand)
        $cpuBrands = array_filter((array) $request->query('cpu_brand', []));
        if (! empty($cpuBrands)) {
            $query->where(function (Builder $q) use ($cpuBrands) {
                foreach ($cpuBrands as $brand) {
                    match ($brand) {
                        'intel' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Intel%')
                              ->orWhere('name', 'like', '%Intel%')
                              ->orWhere('name', 'like', '%i3%')
                              ->orWhere('name', 'like', '%i5%')
                              ->orWhere('name', 'like', '%i7%')
                              ->orWhere('name', 'like', '%i9%')
                              ->orWhere('name', 'like', '%Ultra%');
                        }),
                        'amd' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%AMD%')
                              ->orWhere('name', 'like', '%Ryzen%')
                              ->orWhere('specs->CPU', 'like', '%Ryzen%')
                              ->orWhere('specs->CPU', 'like', '%Threadripper%');
                        }),
                        'apple' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Apple M%')
                              ->orWhere('specs->Chip', 'like', '%Apple%')
                              ->orWhere('name', 'like', '%MacBook%')
                              ->orWhere('name', 'like', '%iPhone%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 5. Lọc theo Dòng CPU (cpu_series)
        $cpuSeries = array_filter((array) $request->query('cpu_series', []));
        if (! empty($cpuSeries)) {
            $query->where(function (Builder $q) use ($cpuSeries) {
                foreach ($cpuSeries as $series) {
                    match ($series) {
                        'i3' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%i3%')->orWhere('name', 'like', '%i3%');
                        }),
                        'i5' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%i5%')->orWhere('name', 'like', '%i5%');
                        }),
                        'i7' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%i7%')->orWhere('name', 'like', '%i7%');
                        }),
                        'i9' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%i9%')->orWhere('name', 'like', '%i9%');
                        }),
                        'ultra' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Ultra%')->orWhere('name', 'like', '%Ultra%');
                        }),
                        'ryzen-3' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Ryzen%3%')->orWhere('name', 'like', '%Ryzen%3%');
                        }),
                        'ryzen-5' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Ryzen%5%')->orWhere('name', 'like', '%Ryzen%5%');
                        }),
                        'ryzen-7' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Ryzen%7%')->orWhere('name', 'like', '%Ryzen%7%');
                        }),
                        'ryzen-9' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Ryzen%9%')->orWhere('name', 'like', '%Ryzen%9%');
                        }),
                        'threadripper' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Threadripper%')->orWhere('name', 'like', '%Threadripper%');
                        }),
                        'm-series' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Apple M%')
                              ->orWhere('name', 'like', '%M2%')
                              ->orWhere('name', 'like', '%M3%')
                              ->orWhere('name', 'like', '%M4%')
                              ->orWhere('name', 'like', '%M5%');
                        }),
                        'm1' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%M1%')->orWhere('name', 'like', '%M1%');
                        }),
                        'm2' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%M2%')->orWhere('name', 'like', '%M2%');
                        }),
                        'm3' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%M3%')->orWhere('name', 'like', '%M3%');
                        }),
                        'm4' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%M4%')->orWhere('name', 'like', '%M4%');
                        }),
                        'm5' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%M5%')->orWhere('name', 'like', '%M5%');
                        }),
                        'm-pro-max' => $q->orWhere(function ($w) {
                            $w->where('specs->CPU', 'like', '%Pro%')
                              ->orWhere('specs->CPU', 'like', '%Max%')
                              ->orWhere('name', 'like', '%Pro%')
                              ->orWhere('name', 'like', '%Max%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 6. Lọc theo Loại / Chuẩn RAM (ram_type)
        $ramTypes = array_filter((array) $request->query('ram_type', []));
        if (! empty($ramTypes)) {
            $query->where(function (Builder $q) use ($ramTypes) {
                foreach ($ramTypes as $type) {
                    match ($type) {
                        'ddr4' => $q->orWhere(function ($w) {
                            $w->where('specs->RAM', 'like', '%DDR4%')->orWhere('specs', 'like', '%DDR4%');
                        }),
                        'ddr5' => $q->orWhere(function ($w) {
                            $w->where('specs->RAM', 'like', '%DDR5%')->orWhere('specs', 'like', '%DDR5%');
                        }),
                        'lpddr5' => $q->orWhere(function ($w) {
                            $w->where('specs->RAM', 'like', '%LPDDR5%')->orWhere('specs', 'like', '%LPDDR5%');
                        }),
                        'unified' => $q->orWhere(function ($w) {
                            $w->where('specs->RAM', 'like', '%Unified%')->orWhere('specs', 'like', '%Unified%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 7. Lọc theo Dung lượng RAM (ram_size)
        $ramSizes = array_filter((array) $request->query('ram_size', []));
        if (! empty($ramSizes)) {
            $query->where(function (Builder $q) use ($ramSizes) {
                foreach ($ramSizes as $size) {
                    $pattern = match ($size) {
                        '4gb' => '4GB',
                        '6gb' => '6GB',
                        '8gb' => '8GB',
                        '12gb' => '12GB',
                        '16gb' => '16GB',
                        '24gb' => '24GB',
                        '32gb' => '32GB',
                        '36gb' => '36GB',
                        '64gb' => '64GB',
                        default => strtoupper($size),
                    };
                    $q->orWhere(function ($w) use ($pattern) {
                        $w->where('specs->RAM', 'like', "%{$pattern}%")
                          ->orWhere('name', 'like', "%{$pattern}%")
                          ->orWhere('specs', 'like', "%{$pattern}%");
                    });
                }
            });
        }

        // 8. Lọc theo Dung lượng ổ cứng / Bộ nhớ lưu trữ (storage)
        $storages = array_filter((array) $request->query('storage', []));
        if (! empty($storages)) {
            $query->where(function (Builder $q) use ($storages) {
                foreach ($storages as $st) {
                    match ($st) {
                        '64gb' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%64GB%')
                              ->orWhere('name', 'like', '%64GB%');
                        }),
                        '128gb' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%128GB%')
                              ->orWhere('name', 'like', '%128GB%');
                        }),
                        '240gb', '256gb' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%256GB%')
                              ->orWhere('specs', 'like', '%240GB%')
                              ->orWhere('name', 'like', '%256GB%')
                              ->orWhere('name', 'like', '%240GB%');
                        }),
                        '512gb' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%512GB%')
                              ->orWhere('name', 'like', '%512GB%');
                        }),
                        '1tb' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%1TB%')
                              ->orWhere('specs', 'like', '%1024GB%')
                              ->orWhere('name', 'like', '%1TB%');
                        }),
                        '2tb' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%2TB%')
                              ->orWhere('name', 'like', '%2TB%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 9. Lọc theo Card đồ họa / VGA (vga)
        $vgas = array_filter((array) $request->query('vga', []));
        if (! empty($vgas)) {
            $query->where(function (Builder $q) use ($vgas) {
                foreach ($vgas as $vga) {
                    match ($vga) {
                        'rtx-3050' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%3050%')->orWhere('name', 'like', '%RTX%3050%');
                        }),
                        'rtx-3060' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%3060%')->orWhere('name', 'like', '%RTX%3060%');
                        }),
                        'rtx-4050' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%4050%')->orWhere('name', 'like', '%RTX%4050%');
                        }),
                        'rtx-4060' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%4060%')->orWhere('name', 'like', '%RTX%4060%');
                        }),
                        'rtx-4070' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%4070%')->orWhere('name', 'like', '%RTX%4070%');
                        }),
                        'rtx-4080' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%4080%')->orWhere('name', 'like', '%RTX%4080%');
                        }),
                        'rtx-4090' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%4090%')->orWhere('name', 'like', '%RTX%4090%');
                        }),
                        'rtx-5050' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%5050%')->orWhere('name', 'like', '%RTX%5050%');
                        }),
                        'rtx-5060' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%5060%')->orWhere('name', 'like', '%RTX%5060%');
                        }),
                        'rtx-5070' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%RTX%5070%')->orWhere('name', 'like', '%RTX%5070%');
                        }),
                        'onboard' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%Iris%')
                              ->orWhere('specs', 'like', '%UHD%')
                              ->orWhere('specs', 'like', '%Arc%')
                              ->orWhere('specs', 'like', '%Radeon%')
                              ->orWhere('specs', 'like', '%GPU%')
                              ->orWhere('specs', 'like', '%tích hợp%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 10. Lọc theo Chip điện thoại (phone_chip)
        $chips = array_filter((array) $request->query('phone_chip', []));
        if (! empty($chips)) {
            $query->where(function (Builder $q) use ($chips) {
                foreach ($chips as $ch) {
                    match ($ch) {
                        'a20' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A20%');
                        }),
                        'a19' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A19%');
                        }),
                        'a18' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A18%')
                              ->where('specs', 'not like', '%A18 Pro%');
                        }),
                        'a18-pro' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A18 Pro%');
                        }),
                        'a17', 'a17-pro' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A17%');
                        }),
                        'a16' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A16%');
                        }),
                        'a15' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A15%');
                        }),
                        'a14' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A14%');
                        }),
                        'a13' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A13%');
                        }),
                        'a11-a12' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%A11%')
                              ->orWhere('specs', 'like', '%A12%');
                        }),
                        'snapdragon' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%Snapdragon%');
                        }),
                        'dimensity' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%Dimensity%');
                        }),
                        'exynos' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%Exynos%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 11. Lọc theo Kích thước màn hình (screen_size)
        $screenSizes = array_filter((array) $request->query('screen_size', []));
        if (! empty($screenSizes)) {
            $query->where(function (Builder $q) use ($screenSizes) {
                foreach ($screenSizes as $ss) {
                    match ($ss) {
                        'under-6' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%5.%')
                              ->orWhere('specs', 'like', '%6.0%');
                        }),
                        '6-6.7' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%6.1%')
                              ->orWhere('specs', 'like', '%6.2%')
                              ->orWhere('specs', 'like', '%6.3%')
                              ->orWhere('specs', 'like', '%6.4%')
                              ->orWhere('specs', 'like', '%6.5%')
                              ->orWhere('specs', 'like', '%6.6%')
                              ->orWhere('specs', 'like', '%6.7%');
                        }),
                        'over-6.7' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%6.8%')
                              ->orWhere('specs', 'like', '%6.9%')
                              ->orWhere('specs', 'like', '%7.%')
                              ->orWhere('specs', 'like', '%8.%');
                        }),
                        '13-14' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%13%')
                              ->orWhere('specs', 'like', '%14%');
                        }),
                        '14' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%14%');
                        }),
                        '15' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%15%');
                        }),
                        '15-16' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%15%')
                              ->orWhere('specs', 'like', '%16%');
                        }),
                        '16' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%16%');
                        }),
                        'over-16' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%17%')
                              ->orWhere('specs', 'like', '%27%');
                        }),
                        default => null,
                    };
                }
            });
        }

        // 12. Lọc theo Pin (battery)
        $batteries = array_filter((array) $request->query('battery', []));
        if (! empty($batteries)) {
            $query->where(function (Builder $q) use ($batteries) {
                foreach ($batteries as $bat) {
                    match ($bat) {
                        'under-4000' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%2%mAh%')
                              ->orWhere('specs', 'like', '%3%mAh%');
                        }),
                        '4000-5000' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%4%mAh%')
                              ->orWhere('specs', 'like', '%5000mAh%')
                              ->orWhere('specs', 'like', '%5000 mAh%');
                        }),
                        'over-5000' => $q->orWhere(function ($w) {
                            $w->where('specs', 'like', '%5%mAh%')
                              ->orWhere('specs', 'like', '%6%mAh%')
                              ->orWhere('specs', 'like', '%7%mAh%')
                              ->orWhere('specs', 'like', '%8%mAh%')
                              ->orWhere('specs', 'like', '%9%mAh%');
                        }),
                        default => null,
                    };
                }
            });
        }

        return $query;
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
                    'url' => $request->url() . (! empty($newParams) ? '?' . http_build_query($newParams) : ''),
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
                $priceLabel = number_format((float) $minPrice, 0, ',', '.') . 'đ – ' . number_format((float) $maxPrice, 0, ',', '.') . 'đ';
            } elseif ($minPrice) {
                $priceLabel = 'Từ ' . number_format((float) $minPrice, 0, ',', '.') . 'đ';
            } elseif ($maxPrice) {
                $priceLabel = 'Đến ' . number_format((float) $maxPrice, 0, ',', '.') . 'đ';
            } elseif ($range) {
                [$min, $max] = array_pad(explode('-', $range, 2), 2, null);
                $priceLabel = number_format((float) $min, 0, ',', '.') . 'đ – ' . number_format((float) $max, 0, ',', '.') . 'đ';
            }

            $newParams = $queryParams;
            unset($newParams['price_min'], $newParams['price_max'], $newParams['price']);

            $chips[] = [
                'key' => 'price',
                'value' => 'price',
                'label' => $priceLabel,
                'url' => $request->url() . (! empty($newParams) ? '?' . http_build_query($newParams) : ''),
            ];
        }

        return $chips;
    }
}
