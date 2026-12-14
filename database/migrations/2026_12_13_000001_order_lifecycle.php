<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('payment_reference', 120)->nullable()->unique();
            $table->string('tracking_number', 100)->nullable();
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('sku')->nullable();
            $table->unsignedSmallInteger('warranty_months')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['sku', 'warranty_months']));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropUnique(['payment_reference']);
            $t->dropIndex(['expires_at']);
            $t->dropColumn(['expires_at', 'paid_at', 'completed_at', 'payment_reference', 'tracking_number']);
        });
    }
};
