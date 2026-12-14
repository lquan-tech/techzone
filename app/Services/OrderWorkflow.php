<?php

namespace App\Services;

use App\Mail\OrderUpdate;
use App\Models\AuditLog;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflow
{
    public function actions(Order $order): array
    {
        $actions = match ($order->status) {
            'pending' => ['confirmed' => 'Xác nhận đơn', 'cancelled' => 'Hủy và hoàn kho'],
            'confirmed' => ['packing' => 'Bắt đầu đóng gói', 'shipping' => 'Bàn giao vận chuyển', 'cancelled' => 'Hủy và hoàn kho'],
            'packing' => ['shipping' => 'Bàn giao vận chuyển', 'cancelled' => 'Hủy và hoàn kho'],
            'shipping' => ['completed' => 'Đã giao & đã thu tiền', 'cancelled' => 'Đã nhận hàng trả, hoàn kho'],
            default => [],
        };
        if ($order->payment_method === 'bank' && $order->payment_status !== 'paid') {
            unset($actions['packing'], $actions['shipping'], $actions['completed']);
            if ($order->expires_at && ! $order->expires_at->isFuture()) {
                unset($actions['confirmed']);
            }
        }
        if ($order->canPay()) {
            $actions['paid'] = 'Ghi nhận đã thu đủ';
        }
        if ($order->payment_status === 'refund_pending') {
            $actions['refunded'] = 'Xác nhận đã hoàn tiền';
        }

        return $actions;
    }

    public function apply(Order $target, string $action, ?string $reference = null, ?string $tracking = null, ?int $amount = null): Order
    {
        return DB::transaction(function () use ($target, $action, $reference, $tracking, $amount) {
            $order = Order::lockForUpdate()->findOrFail($target->id);
            $expired = $action === 'expired';
            if ($expired && ($order->payment_method !== 'bank' || ! $order->expires_at || $order->expires_at->isFuture() || $order->payment_status !== 'unpaid'
                || ! in_array($order->status, Order::BEFORE_SHIPPING, true))) {
                return $order;
            }
            if ($action === 'paid' && $amount !== null) {
                if ($order->payment_method !== 'bank' || (int) $order->total !== $amount) {
                    throw ValidationException::withMessages(['amount' => 'Không khớp số tiền hoặc phương thức thanh toán.']);
                }
                if ($reference && $order->payment_reference === $reference) {
                    return $order;
                }
            }
            $next = $expired ? 'cancelled' : $action;
            if (! isset($this->actions($order)[$next])) {
                throw ValidationException::withMessages(['status' => 'Trạng thái đơn đã thay đổi hoặc thao tác không hợp lệ.']);
            }
            $movements = [];
            if ($next === 'cancelled') {
                if ($order->coupon_code) {
                    Coupon::where('code', $order->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
                }
                foreach ($order->items()->orderBy('product_id')->get() as $line) {
                    $product = Product::lockForUpdate()->find($line->product_id);
                    if (! $product) {
                        throw ValidationException::withMessages(['stock' => 'Thiếu sản phẩm để hoàn kho. Hãy kiểm tra đơn.']);
                    }
                    // Pre-migration orders reserved only the total, never a storage option.
                    $movements[] = $product->changeStock($line->variant, $line->quantity, sharedOnly: $line->sku === null);
                }
                if ($order->payment_status === 'paid' && (float) $order->total > 0) {
                    $order->payment_status = 'refund_pending';
                }
            }
            if ($next === 'paid' || ($next === 'completed' && $order->payment_status !== 'paid')) {
                if ($reference && Order::where('payment_reference', $reference)->whereKeyNot($order->id)->exists()) {
                    throw ValidationException::withMessages(['reference' => 'Giao dịch đã được ghi nhận cho đơn khác.']);
                }
                $order->payment_status = 'paid';
                $order->paid_at = now();
                $order->payment_reference = $next === 'paid' ? $reference : null;
                $order->expires_at = null;
            }
            if ($next === 'refunded') {
                $order->payment_status = 'refunded';
            }
            if ($next === 'shipping') {
                $order->tracking_number = $tracking;
            }
            if ($next === 'completed') {
                $order->completed_at = now();
            }
            if (isset(Order::STATUSES[$next])) {
                $order->status = $next;
            }
            $order->save();
            AuditLog::record('order.'.$action, $order, array_filter([
                'code' => $order->code, 'reference' => $reference, 'tracking' => $tracking, 'stock' => $movements,
            ]));
            OrderUpdate::sendAfterCommit($order);

            return $order;
        }, 3);
    }
}
