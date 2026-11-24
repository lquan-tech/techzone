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

    public function add(Product $product, int $quantity = 1, ?string $variant = null): Cart
    {
        $cart = $this->current();
        $option = $product->getStorageOption($variant) ?? ($variant ? null : $product->defaultStorageOption());
        $variantLabel = $option ? $option['storage'] : ($variant ?: null);
        $unitPrice = $option ? (float) $option['final_price'] : (float) $product->final_price;
        $maxStock = $option ? max(1, (int) $option['stock']) : max(1, (int) $product->stock);

        $quantity = max(1, min($quantity, $maxStock));

        $itemQuery = $cart->items()->where('product_id', $product->id);
        if ($variantLabel !== null) {
            $itemQuery->where('variant', $variantLabel);
        } else {
            $itemQuery->whereNull('variant');
        }
        $item = $itemQuery->first();

        if ($item) {
            $item->update([
                'quantity' => min($item->quantity + $quantity, $maxStock),
                'price' => $unitPrice,
            ]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'variant' => $variantLabel,
                'quantity' => $quantity,
                'price' => $unitPrice,
            ]);
        }

        return $cart->load('items.product');
    }

    public function update(CartItem $item, int $quantity): void
    {
        $max = max(1, (int) ($item->product?->stock ?? 1));
        if ($item->variant && $item->product) {
            $opt = $item->product->getStorageOption($item->variant);
            if ($opt) {
                $max = max(1, (int) $opt['stock']);
            }
        }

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
