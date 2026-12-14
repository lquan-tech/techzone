<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'packing' => 'Đang đóng gói',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã huỷ',
    ];

    public const BEFORE_SHIPPING = ['pending', 'confirmed', 'packing'];

    public const OPEN_STATUSES = [...self::BEFORE_SHIPPING, 'shipping'];

    protected $fillable = [
        'code', 'user_id', 'customer_name', 'phone', 'email', 'province',
        'district', 'ward', 'address', 'note', 'subtotal', 'discount',
        'shipping_fee', 'total', 'coupon_code', 'status', 'payment_method',
        'payment_status', 'store_device',
        'expires_at', 'paid_at', 'completed_at', 'payment_reference', 'tracking_number',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'total' => 'decimal:2',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cod' => 'Khi nhận hàng (COD)',
            'bank' => 'Chuyển khoản ngân hàng / VietQR',
            default => $this->payment_method,
        };
    }

    public function paymentLabel(): string
    {
        if ((float) $this->total === 0.0) {
            return 'Không cần thanh toán';
        }

        return match ($this->payment_status) {
            'paid' => 'Đã thu tiền',
            'refund_pending' => 'Chờ hoàn tiền',
            'refunded' => 'Đã hoàn tiền',
            default => 'Chưa thanh toán',
        };
    }

    public function canPay(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true) && $this->payment_status === 'unpaid'
            && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function scopeRecent($query)
    {
        return $query->latest();
    }
}
