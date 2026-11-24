<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart)
    {
    }

    public function index()
    {
        $cart = $this->cart->current();

        return view('cart', compact('cart'));
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $quantity = max(1, (int) $request->input('quantity', 1));
        $variant = $request->input('variant') ?: $request->input('storage');
        $this->cart->add($product, $quantity, $variant);

        $title = $product->name . ($variant ? " ({$variant})" : '');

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

        $quantity = (int) $request->input('quantity', 1);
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
