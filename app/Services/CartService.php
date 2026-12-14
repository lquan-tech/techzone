<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function current(): Cart
    {
        $cart = auth()->check()
            ? Cart::firstOrCreate(['user_id' => auth()->id()])
            : Cart::firstOrCreate(['session_id' => session()->getId(), 'user_id' => null]);

        return $cart->loadMissing('items.product');
    }

    public function count(): int
    {
        $cart = auth()->check()
            ? Cart::query()->where('user_id', auth()->id())->first()
            : Cart::query()->whereNull('user_id')->where('session_id', session()->getId())->first();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    public function add(Product $product, int $quantity = 1, ?string $variant = null): Cart
    {
        $cart = $this->current();
        DB::transaction(function () use ($cart, $product, $quantity, $variant) {
            Cart::lockForUpdate()->findOrFail($cart->id);
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $variant ??= $product->defaultStorageOption()['storage'] ?? null;
            $offer = $product->checkQuantity($variant, $quantity);
            $line = $cart->items()->firstOrNew(['product_id' => $product->id, 'variant' => $offer['storage']]);
            $product->checkQuantity($offer['storage'], $quantity + (int) $line->quantity);
            $productTotal = $cart->items()->where('product_id', $product->id)->sum('quantity') + $quantity;
            if ($productTotal > $product->stock) {
                throw ValidationException::withMessages(['cart' => "Tổng tồn kho {$product->name} chỉ còn {$product->stock}."]);
            }
            $line->quantity = (int) $line->quantity + $quantity;
            $line->price = $offer['final_price'];
            $line->save();
        }, 3);

        return $cart->load('items.product');
    }

    public function update(CartItem $item, int $quantity): void
    {
        DB::transaction(function () use ($item, $quantity) {
            $cart = Cart::lockForUpdate()->findOrFail($item->cart_id);
            $line = $cart->items()->findOrFail($item->id);
            $offer = $line->product->checkQuantity($line->variant, $quantity);
            $other = $cart->items()->where('product_id', $line->product_id)->whereKeyNot($line->id)->sum('quantity');
            if ($other + $quantity > $line->product->stock) {
                throw ValidationException::withMessages(['cart' => 'Tổng số lượng các phiên bản vượt quá tồn kho.']);
            }
            $line->update(['quantity' => $quantity, 'price' => $offer['final_price']]);
        });
    }

    public function remove(CartItem $item): void
    {
        DB::transaction(function () use ($item) {
            Cart::lockForUpdate()->findOrFail($item->cart_id);
            $item->delete();
        });
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
    }

    public function mergeGuestCart(string $sessionId): void
    {
        if (! auth()->check()) {
            return;
        }

        DB::transaction(function () use ($sessionId) {
            $this->mergeLocked($sessionId);
        }, 3);
    }

    private function mergeLocked(string $sessionId): void
    {
        $guest = Cart::query()->lockForUpdate()
            ->where('session_id', $sessionId)
            ->whereNull('user_id')
            ->first();

        if (! $guest) {
            return;
        }

        $userCart = Cart::lockForUpdate()->firstOrCreate(['user_id' => auth()->id()]);

        foreach ($guest->items()->lockForUpdate()->get() as $item) {
            $existing = $userCart->items()->where('product_id', $item->product_id)->where('variant', $item->variant)->lockForUpdate()->first();

            if ($existing) {
                $existing->update([
                    'quantity' => $existing->quantity + $item->quantity,
                ]);
            } else {
                $userCart->items()->create([
                    'product_id' => $item->product_id,
                    'variant' => $item->variant,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                ]);
            }
        }

        $guest->items()->delete();
        $guest->delete();
    }
}
