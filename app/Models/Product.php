<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Product extends Model
{
    use HasFactory;

    public const LOW_STOCK = 5;

    protected $fillable = [
        'category_id', 'brand_id', 'name', 'slug', 'sku', 'short_description',
        'description', 'price', 'sale_price', 'stock', 'thumbnail', 'specs',
        'warranty_months', 'sold_count', 'is_active', 'is_featured',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'specs' => 'array',
        'stock' => 'integer',
        'warranty_months' => 'integer',
        'sold_count' => 'integer',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('is_approved', true)->latest();
    }

    protected function averageRating(): Attribute
    {
        return Attribute::get(function () {
            if (array_key_exists('approved_reviews_avg_rating', $this->attributes)) {
                return round((float) $this->attributes['approved_reviews_avg_rating'], 1);
            }

            if ($this->relationLoaded('approvedReviews')) {
                return round((float) $this->approvedReviews->avg('rating'), 1);
            }

            return round((float) $this->approvedReviews()->avg('rating'), 1);
        });
    }

    protected function reviewsCount(): Attribute
    {
        return Attribute::get(function () {
            if (array_key_exists('approved_reviews_count', $this->attributes)) {
                return (int) $this->attributes['approved_reviews_count'];
            }

            if ($this->relationLoaded('approvedReviews')) {
                return $this->approvedReviews->count();
            }

            return $this->approvedReviews()->count();
        });
    }

    public function scopeWithRatingStats(Builder $query): Builder
    {
        return $query
            ->withAvg('approvedReviews', 'rating')
            ->withCount('approvedReviews');
    }

    protected function finalPrice(): Attribute
    {
        return Attribute::get(function () {
            if ($this->sale_price !== null && (float) $this->sale_price > 0 && (float) $this->sale_price < (float) $this->price) {
                return (float) $this->sale_price;
            }

            return (float) $this->price;
        });
    }

    protected function discountPercent(): Attribute
    {
        return Attribute::get(function () {
            $price = (float) $this->price;
            $final = $this->final_price;

            if ($price <= 0 || $final >= $price) {
                return 0;
            }

            return (int) round((($price - $final) / $price) * 100);
        });
    }

    public function hasStorageOptions(): bool
    {
        return ! empty($this->specs['storage_options']) && is_array($this->specs['storage_options']);
    }

    /** Expand inventory before filtering/pagination, both for storefront pricing and admin alerts. */
    public static function storageRows(): QueryBuilder
    {
        $rows = DB::table('products as p');
        if (DB::getDriverName() === 'sqlite') {
            $rows->crossJoin(DB::raw("json_each(p.specs, '$.storage_options') as v"))
                ->selectRaw("p.id as pid, json_extract(v.value,'$.storage') as capacity,
                    coalesce(json_extract(v.value,'$.stock'), p.stock) as available,
                    coalesce(json_extract(v.value,'$.price'), p.price) as regular,
                    json_extract(v.value,'$.sale_price') as sale");
        } else {
            $rows->crossJoin(DB::raw("JSON_TABLE(p.specs, '$.storage_options[*]' COLUMNS (
                capacity VARCHAR(50) PATH '$.storage', available INT PATH '$.stock',
                regular DECIMAL(12,2) PATH '$.price', sale DECIMAL(12,2) PATH '$.sale_price')) as v"))
                ->selectRaw('p.id as pid, capacity, coalesce(available,p.stock) as available, coalesce(regular,p.price) as regular, sale');
        }

        return DB::query()->fromSub($rows, 'variants');
    }

    public function scopeLowStock(Builder $query): Builder
    {
        $minimum = self::storageRows()->selectRaw('pid, min(available) as variant_min')->groupBy('pid');

        return $query->active()->leftJoinSub($minimum, 'limits', 'limits.pid', '=', 'products.id')
            ->where(fn ($q) => $q->where('stock', '<=', self::LOW_STOCK)->orWhere('variant_min', '<=', self::LOW_STOCK))
            ->orderByRaw('case when variant_min < stock then variant_min else stock end');
    }

    public function lowStorageLabels(): string
    {
        return collect($this->specs['storage_options'] ?? [])
            ->filter(fn ($o) => isset($o['stock']) && $o['stock'] <= self::LOW_STOCK)
            ->map(fn ($o) => $o['storage'].': '.$o['stock'])->implode(' · ');
    }

    public function storageOptions(): array
    {
        if (! $this->hasStorageOptions()) {
            return [];
        }

        return array_values(array_map(function ($opt) {
            $price = (float) ($opt['price'] ?? $this->price);
            $sale = isset($opt['sale_price']) && (float) $opt['sale_price'] > 0 ? (float) $opt['sale_price'] : null;
            $final = $sale !== null && $sale < $price ? $sale : $price;
            $discount = $price > 0 && $final < $price ? (int) round((($price - $final) / $price) * 100) : 0;

            return [
                'storage' => (string) ($opt['storage'] ?? ''),
                'price' => $price,
                'sale_price' => $sale,
                'final_price' => $final,
                'discount_percent' => $discount,
                'stock' => max(0, min($this->stock, (int) ($opt['stock'] ?? $this->stock))),
            ];
        }, $this->specs['storage_options']));
    }

    public function getStorageOption(?string $storage): ?array
    {
        if (! $storage) {
            return null;
        }

        foreach ($this->storageOptions() as $opt) {
            if (strcasecmp($opt['storage'], trim($storage)) === 0) {
                return $opt;
            }
        }

        return null;
    }

    public function defaultStorageOption(): ?array
    {
        $options = collect($this->storageOptions())->sortBy('final_price');

        return $options->first(fn ($o) => $o['stock'] > 0) ?? $options->first();
    }

    public function startingPrice(): float
    {
        return $this->defaultStorageOption()['final_price'] ?? $this->final_price;
    }

    public function canRecommend(?float $budget): bool
    {
        $stock = $this->defaultStorageOption()['stock'] ?? $this->stock;

        return $stock > 0 && ($budget === null || $this->startingPrice() <= $budget);
    }

    public function offer(?string $variant): array
    {
        $option = $this->getStorageOption($variant);
        if (! $this->is_active || (! $option && ($this->hasStorageOptions() || $variant !== null))) {
            throw ValidationException::withMessages(['cart' => "Phiên bản của {$this->name} không còn bán. Vui lòng chọn lại."]);
        }

        return $option ?? [
            'storage' => null, 'final_price' => $this->final_price, 'stock' => $this->stock,
            'price' => (float) $this->price, 'discount_percent' => $this->discount_percent,
        ];
    }

    public function checkQuantity(?string $variant, int $quantity): array
    {
        $offer = $this->offer($variant);
        if ($quantity < 1 || $quantity > $offer['stock']) {
            throw ValidationException::withMessages([
                'cart' => trim($this->name.' '.$variant).' chỉ còn '.$offer['stock'].' sản phẩm. Vui lòng kiểm tra giỏ hàng.',
            ]);
        }

        return $offer;
    }

    public function skuFor(?string $variant): string
    {
        return ($this->sku ?: 'TZ-'.$this->id).($variant ? '-'.strtoupper($variant) : '');
    }

    public function descriptionHtml(): string
    {
        // Older seeders and the SQL snapshot appended this exact paragraph to every product.
        return preg_replace(
            '~<p>Sản phẩm chính hãng, bảo hành \d+ tháng, hỗ trợ trả góp 0% và giao hàng toàn quốc\.</p>\s*\z~u',
            '',
            (string) $this->description
        );
    }

    public function plainDescription(): string
    {
        $text = str_ireplace(['</p>', '</li>'], "\n", $this->descriptionHtml());

        return trim(str_replace("\r\n", "\n", html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** Caller holds a row lock. Imported models may have a shared cap below the sum of their variants. */
    public function changeStock(?string $variant, int $delta, bool $sharedOnly = false): array
    {
        if ($delta < 0) {
            $this->checkQuantity($variant, -$delta);
        }
        $movement = ['product_id' => $this->id, 'variant' => $variant, 'delta' => $delta, 'before' => $this->stock];
        if (! $sharedOnly && ($this->hasStorageOptions() || $variant !== null)) {
            $specs = $this->specs;
            $index = collect($specs['storage_options'] ?? [])->search(fn ($o) => strcasecmp($o['storage'], (string) $variant) === 0);
            if ($index === false) {
                throw ValidationException::withMessages(['cart' => "Cần kiểm tra lại phiên bản {$variant} của {$this->name}."]);
            }
            $stock = $specs['storage_options'][$index]['stock'] ?? $this->stock;
            $movement['variant_before'] = $stock;
            $movement['variant_after'] = $stock + $delta;
            $specs['storage_options'][$index]['stock'] = $stock + $delta;
            $this->specs = $specs;
        }
        $this->stock += $delta;
        $this->sold_count = max(0, $this->sold_count - $delta);
        $this->save();

        return $movement + ['after' => $this->stock];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        $words = preg_split('/\s+/u', trim($term), 12, PREG_SPLIT_NO_EMPTY);
        foreach ($words as $word) {
            $slug = Str::slug($word);
            if ($slug === '') {
                continue;
            }
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
            $query->where(function (Builder $q) use ($like, $slug) {
                $q->where('name', 'like', $like)->orWhere('slug', 'like', "%$slug%")->orWhere('sku', 'like', $like);
                if (! ctype_digit($slug)) {
                    $q->orWhere('short_description', 'like', $like);
                }
            });
        }

        return $query;
    }

    public function listedOption(array $storage = []): ?array
    {
        $labels = array_map('strtolower', $storage);
        $eligible = collect($this->storageOptions())->filter(fn ($o) => (! $labels || in_array(strtolower($o['storage']), $labels, true))
            && ($this->listing_price === null || (float) $o['final_price'] === (float) $this->listing_price)
        )->sortBy('final_price');

        return $eligible->first(fn ($o) => $o['stock'] > 0) ?? $eligible->first() ?? $this->defaultStorageOption();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
