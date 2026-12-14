<?php

namespace App\Services;

use App\Mail\OrderUpdate;
use App\Models\AuditLog;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function quote(Cart $cart, ?string $code = null, bool $lock = false): array
    {
        $subtotal = $cart->subtotal();
        $shipping = $cart->shippingFee();
        $coupon = null;
        $code = strtoupper(trim((string) $code));
        if ($code !== '') {
            $coupon = Coupon::where('code', $code)->when($lock, fn ($q) => $q->lockForUpdate())->first();
            if (! $coupon?->isUsable($subtotal)) {
                throw ValidationException::withMessages(['coupon_code' => 'Mã đã hết hạn, hết lượt hoặc chưa đủ điều kiện.']);
            }
        }
        $discount = (int) round($coupon?->discountFor($subtotal) ?? 0);
        $total = $subtotal + $shipping - $discount;
        $fingerprint = hash('sha256', json_encode($cart->items->sortBy('id')->map(
            fn ($i) => [$i->id, $i->variant, $i->quantity, $i->price]
        )->values()));

        return compact('subtotal', 'shipping', 'discount', 'total', 'coupon', 'fingerprint');
    }

    public function place(Cart $cart, array $data): Order
    {
        return DB::transaction(function () use ($cart, $data) {
            $cart = Cart::lockForUpdate()->findOrFail($cart->id);
            $lines = $cart->items()->orderBy('product_id')->orderBy('id')->lockForUpdate()->get();
            $cart->setRelation('items', $lines);
            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Giỏ đã được xử lý hoặc đang trống.']);
            }

            $quote = $this->quote($cart, $data['coupon_code'] ?? null, true);
            if ($quote['subtotal'] > 9999999999) {
                throw ValidationException::withMessages(['cart' => 'Đơn hàng vượt giới hạn 9.999.999.999₫. Vui lòng chia nhỏ đơn.']);
            }
            if (isset($data['fingerprint']) && ! hash_equals($quote['fingerprint'], $data['fingerprint'])) {
                throw ValidationException::withMessages(['cart' => 'Giỏ hàng đã thay đổi. Vui lòng kiểm tra lại tổng tiền.']);
            }
            if (isset($data['quoted_total']) && (int) $data['quoted_total'] !== (int) $quote['total']) {
                throw ValidationException::withMessages(['coupon_code' => 'Hãy áp dụng lại mã và kiểm tra tổng tiền trước khi đặt.']);
            }

            $items = [];
            $movements = [];
            foreach ($lines as $line) {
                $product = Product::lockForUpdate()->find($line->product_id);
                if (! $product) {
                    throw ValidationException::withMessages(['cart' => 'Sản phẩm đã ngừng bán.']);
                }
                $offer = $product->checkQuantity($line->variant, $line->quantity);
                if ((float) $line->price !== (float) $offer['final_price']) {
                    throw ValidationException::withMessages(['cart' => "Giá {$product->name} đã đổi. Vui lòng kiểm tra giá mới."]);
                }
                $movements[] = $product->changeStock($line->variant, -$line->quantity);
                $items[] = [
                    'product_id' => $product->id, 'variant' => $line->variant,
                    'product_name' => $product->name.($line->variant ? ' ('.$line->variant.')' : ''),
                    'sku' => $product->skuFor($line->variant), 'warranty_months' => $product->warranty_months,
                    'price' => $line->price, 'quantity' => $line->quantity, 'subtotal' => $line->subtotal,
                ];
            }
            unset($data['fingerprint'], $data['quoted_total'], $data['coupon_code']);
            $covered = $quote['total'] == 0;
            $order = Order::create($data + [
                'code' => 'TT'.now()->format('ymd').strtoupper(Str::random(8)),
                'user_id' => auth()->id(), 'status' => 'pending', 'payment_status' => $covered ? 'paid' : 'unpaid',
                'paid_at' => $covered ? now() : null,
                'subtotal' => $quote['subtotal'], 'shipping_fee' => $quote['shipping'],
                'discount' => $quote['discount'], 'total' => $quote['total'],
                'coupon_code' => $quote['coupon']?->code,
                'expires_at' => ! $covered && $data['payment_method'] === 'bank' ? now()->addMinutes(30) : null,
            ]);
            $order->items()->createMany($items);
            $quote['coupon']?->increment('used_count');
            $cart->items()->delete();
            AuditLog::record('order.created', $order, ['code' => $order->code, 'stock' => $movements]);
            OrderUpdate::sendAfterCommit($order);

            return $order;
        }, 3);
    }
}
