<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index()
    {
        $cart = $this->cart->current();

        return view('cart', compact('cart'));
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $request->validate(['quantity' => 'sometimes|integer|min:1|max:999', 'variant' => 'nullable|string|max:50', 'storage' => 'nullable|string|max:50']);
        $quantity = (int) $request->input('quantity', 1);
        $variant = $request->input('variant') ?: $request->input('storage');
        $this->cart->add($product, $quantity, $variant);
        $request->attributes->set('store.success', true);
        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        $title = $product->name.($variant ? " ({$variant})" : '');

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Đã thêm "'.$title.'" vào giỏ hàng.',
                'cart_count' => $this->cart->count(),
            ]);
        }

        return back()->with('status', 'Đã thêm "'.$title.'" vào giỏ hàng.');
    }

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($item);

        $quantity = (int) $request->validate(['quantity' => 'required|integer|min:1|max:999'])['quantity'];
        $this->cart->update($item, $quantity);

        return redirect()->route('cart.index')->with('status', 'Đã cập nhật giỏ hàng.');
    }

    public function remove(CartItem $item)
    {
        $this->authorizeItem($item);
        $this->cart->remove($item);

        return redirect()->route('cart.index')->with('status', 'Đã xoá sản phẩm khỏi giỏ hàng.');
    }

    private function authorizeItem(CartItem $item): void
    {
        abort_unless($item->cart_id === $this->cart->current()->id, 403);
    }
}
