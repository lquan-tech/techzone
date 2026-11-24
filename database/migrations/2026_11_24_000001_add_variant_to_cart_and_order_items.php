<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Thêm cột variant cho cart_items nếu chưa tồn tại
        if (! Schema::hasColumn('cart_items', 'variant')) {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->string('variant', 50)->nullable()->after('product_id');
            });
        }

        // 2. Cập nhật unique index cho cart_items
        // Trong MySQL, cart_id có foreign key constraint nên cần index độc lập trước khi drop unique (cart_id, product_id)
        try {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->index('cart_id', 'cart_items_cart_id_index');
            });
        } catch (\Throwable $e) {
            // Index có thể đã tồn tại
        }

        try {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->dropUnique('cart_items_cart_id_product_id_unique');
            });
        } catch (\Throwable $e) {
            // Index có thể đã được drop
        }

        try {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->unique(['cart_id', 'product_id', 'variant'], 'cart_items_cart_id_product_id_variant_unique');
            });
        } catch (\Throwable $e) {
            // Unique index mới có thể đã tồn tại
        }

        // 3. Thêm cột variant cho order_items nếu chưa tồn tại
        if (! Schema::hasColumn('order_items', 'variant')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->string('variant', 50)->nullable()->after('product_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_items', 'variant')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('variant');
            });
        }

        try {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->dropUnique('cart_items_cart_id_product_id_variant_unique');
            });
        } catch (\Throwable $e) {
        }

        try {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->unique(['cart_id', 'product_id'], 'cart_items_cart_id_product_id_unique');
            });
        } catch (\Throwable $e) {
        }

        if (Schema::hasColumn('cart_items', 'variant')) {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->dropColumn('variant');
            });
        }
    }
};
