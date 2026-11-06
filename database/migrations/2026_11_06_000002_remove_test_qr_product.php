<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('products')->where('slug', 'test-qr-10k')->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        DB::table('product_images')->whereIn('product_id', $ids)->delete();
        DB::table('cart_items')->whereIn('product_id', $ids)->delete();
        DB::table('reviews')->whereIn('product_id', $ids)->delete();
        DB::table('order_items')->whereIn('product_id', $ids)->update(['product_id' => null]);
        DB::table('products')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        // Sản phẩm test đã xoá, không khôi phục.
    }
};
