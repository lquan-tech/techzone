<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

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
                'stock' => (int) ($opt['stock'] ?? $this->stock),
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
        $options = $this->storageOptions();

        return $options[0] ?? null;
    }

    public function startingPrice(): float
    {
        if ($this->hasStorageOptions()) {
            $prices = array_column($this->storageOptions(), 'final_price');

            return ! empty($prices) ? (float) min($prices) : (float) $this->final_price;
        }

        return (float) $this->final_price;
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

        $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($term)).'%';

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', $term)
                ->orWhere('sku', 'like', $term)
                ->orWhere('short_description', 'like', $term);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
