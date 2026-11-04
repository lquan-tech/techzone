<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;

class CartService
{
    public function current(): Cart
    {
        $cart = auth()->check()
            ? Cart::firstOrCreate(['user_id' => auth()->id()])
            : Cart::firstOrCreate(['session_id' => session()->getId()]);

        return $cart->loadMissing('items.product');
    }

    public function count(): int
    {
        $cart = auth()->check()
            ? Cart::query()->where('user_id', auth()->id())->first()
            : Cart::query()->where('session_id', session()->getId())->first();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    public function add(Product $product, int $quantity = 1): Cart
    {
        $cart = $this->current();
        $max = max(1, $product->stock);
        $quantity = max(1, min($quantity, $max));

        $item = $cart->items()->where('product_id', $product->id)->first();

        if ($item) {
            $item->update([
                'quantity' => min($item->quantity + $quantity, $max),
                'price' => $product->final_price,
            ]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $product->final_price,
            ]);
        }

        return $cart->load('items.product');
    }

    public function update(CartItem $item, int $quantity): void
    {
        $max = max(1, $item->product->stock);

        $item->update(['quantity' => max(1, min($quantity, $max))]);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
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

        $guest = Cart::query()
            ->where('session_id', $sessionId)
            ->whereNull('user_id')
            ->with('items.product')
            ->first();

        if (! $guest) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => auth()->id()]);

        foreach ($guest->items as $item) {
            $existing = $userCart->items()->where('product_id', $item->product_id)->first();

            if ($existing) {
                $existing->update([
                    'quantity' => min($existing->quantity + $item->quantity, max(1, (int) $item->product?->stock)),
                ]);
            } else {
                $userCart->items()->create([
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                ]);
            }
        }

        $guest->items()->delete();
        $guest->delete();
    }
}
