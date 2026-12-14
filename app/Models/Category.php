<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id', 'name', 'slug', 'image', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    public function descendantIds(): array
    {
        $ids = [$this->id];

        foreach ($this->children as $child) {
            if (! $child->is_active) {
                continue;
            }
            $ids = array_merge($ids, $child->descendantIds());
        }

        if ($this->slug === 'laptop') {
            $macbook = self::active()->where('slug', 'macbook')->first();
            if ($macbook) {
                $ids[] = $macbook->id;
            }
        }

        return array_values(array_unique($ids));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Xác định loại thiết bị cho bộ lọc cấu hình: 'pc', 'laptop', 'macbook', 'phone', hoặc null.
     */
    public function deviceType(): ?string
    {
        $slug = $this->slug;
        $parentSlug = $this->parent?->slug ?? '';

        if ($slug === 'macbook' || $parentSlug === 'macbook' || str_contains($slug, 'macbook')) {
            return 'macbook';
        }

        if (in_array($slug, ['tablet', 'phu-kien'], true)) {
            return $slug;
        }
        if (in_array($parentSlug, ['tablet', 'phu-kien'], true)) {
            return $parentSlug;
        }

        if (
            in_array($slug, ['pc-man-hinh', 'pc', 'pc-gaming', 'pc-do-hoa', 'pc-van-phong'])
            || in_array($parentSlug, ['pc-man-hinh', 'pc'])
            || str_starts_with($slug, 'pc-')
            || $slug === 'pc'
        ) {
            return 'pc';
        }

        if (
            in_array($slug, ['laptop', 'laptop-gaming', 'laptop-van-phong', 'laptop-do-hoa'])
            || in_array($parentSlug, ['laptop'])
            || str_contains($slug, 'laptop')
        ) {
            return 'laptop';
        }

        if (
            in_array($slug, ['dien-thoai', 'phone', 'smartphone'])
            || in_array($parentSlug, ['dien-thoai', 'phone'])
            || str_contains($slug, 'dien-thoai')
            || str_contains($slug, 'phone')
        ) {
            return 'phone';
        }

        return null;
    }
}
