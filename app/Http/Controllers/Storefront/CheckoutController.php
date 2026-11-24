<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use App\Services\VietQrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index(CartService $cartService)
    {
        $cart = $cartService->current();

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng đang trống.');
        }

        $subtotal = $cart->subtotal();
        $shipping = $this->shippingFee($subtotal);

        return view('checkout', compact('cart', 'subtotal', 'shipping'));
    }

    public function store(Request $request, CartService $cartService)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^(0|\+84)[0-9]{9,10}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'ward' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cod,bank'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $cart = $cartService->current();

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng đang trống.');
        }

        $subtotal = $cart->subtotal();
        $shipping = $this->shippingFee($subtotal);
        $coupon = null;
        $discount = 0.0;

        if (! empty($data['coupon_code'])) {
            $coupon = Coupon::query()->where('code', strtoupper($data['coupon_code']))->first();

            if (! $coupon || ! $coupon->isUsable($subtotal)) {
                return back()->withInput()->withErrors([
                    'coupon_code' => 'Mã giảm giá không hợp lệ, đã hết hạn hoặc chưa đạt giá trị tối thiểu.',
                ]);
            }

            $discount = $coupon->discountFor($subtotal);
        }

        $order = DB::transaction(function () use ($cart, $data, $subtotal, $shipping, $discount, $coupon) {
            foreach ($cart->items as $item) {
                $product = Product::query()->lockForUpdate()->find($item->product_id);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => 'Sản phẩm "'.$item->product?->name.'" không còn kinh doanh.',
                    ]);
                }

                if ($product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => 'Sản phẩm "'.$product->name.'" chỉ còn '.$product->stock.' sản phẩm.',
                    ]);
                }

                $product->decrement('stock', $item->quantity);
                $product->increment('sold_count', $item->quantity);
            }

            $order = Order::create([
                'code' => $this->generateCode(),
                'user_id' => auth()->id(),
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'province' => $data['province'],
                'district' => $data['district'] ?? null,
                'ward' => $data['ward'] ?? null,
                'address' => $data['address'],
                'note' => $data['note'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_fee' => $shipping,
                'total' => max(0, $subtotal - $discount) + $shipping,
                'coupon_code' => $coupon?->code,
                'status' => 'pending',
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
            ]);

            foreach ($cart->items as $item) {
                $productTitle = ($item->product?->name ?? 'Sản phẩm') . ($item->variant ? ' ('.$item->variant.')' : '');
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name' => $productTitle,
                    'variant' => $item->variant,
                    'price' => $item->price,
                    'quantity' => $item->quantity,
                    'subtotal' => $item->price * $item->quantity,
                ]);
            }

            if ($coupon) {
                $coupon->increment('used_count');
            }

            $cart->items()->delete();

            return $order;
        });

        return redirect()
            ->route('checkout.success', $order->code)
            ->with('order_code', $order->code);
    }

    public function success(Request $request, string $code, VietQrService $vietQr)
    {
        $order = Order::query()->with('items')->where('code', $code)->firstOrFail();

        $ownsOrder = auth()->check() && $order->user_id === auth()->id();
        $fromCheckout = $request->session()->get('order_code') === $code;

        abort_unless($ownsOrder || $fromCheckout, 403);

        $vietQrUrl = $order->payment_method === 'bank' ? $vietQr->qrUrl($order) : null;
        $vietQrBank = $vietQr->bankDetails();

        return view('checkout-success', compact('order', 'vietQrUrl', 'vietQrBank'));
    }

    private function shippingFee(float $subtotal): float
    {
        return $subtotal >= 5000000 ? 0.0 : 50000.0;
    }

    private function generateCode(): string
    {
        do {
            $code = 'TT'.now()->format('ymd').strtoupper(Str::random(5));
        } while (Order::query()->where('code', $code)->exists());

        return $code;
    }
}
