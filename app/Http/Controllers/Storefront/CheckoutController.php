<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\StoreMetrics;
use App\Services\VietQrService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private CartService $carts, private CheckoutService $checkout) {}

    public function index(Request $request)
    {
        $cart = $this->carts->current();
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng đang trống.');
        }
        try {
            $reserved = $cart->items->groupBy('product_id')->map->sum('quantity');
            foreach ($cart->items as $line) {
                $offer = $line->product->checkQuantity($line->variant, $line->quantity);
                if ($reserved[$line->product_id] > $line->product->stock) {
                    throw ValidationException::withMessages(['cart' => "Tổng kho {$line->product->name} chỉ còn {$line->product->stock}. Vui lòng giảm số lượng."]);
                }
                if ((float) $line->price !== (float) $offer['final_price']) {
                    $line->update(['price' => $offer['final_price']]);
                    $request->session()->now('error', 'Giá đã thay đổi. Vui lòng kiểm tra tổng tiền mới.');
                }
            }
        } catch (ValidationException $e) {
            return redirect()->route('cart.index')->withErrors($e->errors());
        }

        return view('checkout', $this->checkout->quote($cart) + compact('cart'));
    }

    public function quote(Request $request)
    {
        $request->validate(['coupon_code' => 'nullable|string|max:50']);
        $cart = $this->carts->current();
        abort_if($cart->items->isEmpty(), 422, 'Giỏ hàng đang trống.');
        $quote = $this->checkout->quote($cart, $request->input('coupon_code'));
        if (! $request->expectsJson()) {
            $request->flash();

            return view('checkout', $quote + compact('cart'));
        }

        return response()->json(array_intersect_key($quote, array_flip(['total', 'discount', 'fingerprint'])));
    }

    public function store(Request $request)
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
            'fingerprint' => ['sometimes', 'string', 'size:64'],
            'quoted_total' => ['sometimes', 'integer', 'min:0'],
        ]);
        $data['store_device'] = StoreMetrics::device($request);
        $order = $this->checkout->place($this->carts->current(), $data);
        $request->attributes->set('store.success', true);
        if (! $order->user_id) {
            $orders = array_filter($request->session()->get('guest_orders', []), fn ($until) => $until > now()->timestamp);
            $orders[$order->code] = now()->addHours(2)->timestamp;
            $request->session()->put('guest_orders', array_slice($orders, -20, null, true));
        }

        return redirect()->route('checkout.success', $order->code);
    }

    public function success(Request $request, string $code, VietQrService $vietQr)
    {
        $order = Order::with('items')->where('code', $code)->firstOrFail();
        if ($order->user_id && ! $request->user() && ! $request->expectsJson()) {
            return redirect()->guest(route('login'))->with('status', 'Vui lòng đăng nhập bằng tài khoản đặt đơn để xem chi tiết.');
        }
        $owns = auth()->check() && $order->user_id === auth()->id();
        $guest = ! $order->user_id && (($request->session()->get('guest_orders', [])[$code] ?? 0) > now()->timestamp
            || $request->session()->get('order_code') === $code || $request->hasValidSignature(false));
        abort_unless($owns || $guest, 403);
        if ($request->expectsJson()) {
            return response()->json(['can_pay' => $order->canPay(), 'payment' => $order->payment_status])
                ->header('Cache-Control', 'private, no-store');
        }
        $vietQrUrl = $order->payment_method === 'bank' && $order->canPay() ? $vietQr->qrUrl($order) : null;
        $vietQrBank = $vietQr->bankDetails();

        return response()->view('checkout-success', compact('order', 'vietQrUrl', 'vietQrBank'))
            ->header('Cache-Control', 'private, no-store');
    }
}
