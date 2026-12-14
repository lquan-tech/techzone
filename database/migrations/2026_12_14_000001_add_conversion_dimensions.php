<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_visits', function (Blueprint $table) {
            $table->string('device', 12)->nullable();
            $table->timestamp('product_at')->nullable();
            $table->unsignedInteger('searches')->default(0);
            $table->unsignedInteger('empty_searches')->default(0);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->string('store_device', 12)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('store_device'));
        Schema::table('store_visits', fn (Blueprint $table) => $table->dropColumn(['device', 'product_at', 'searches', 'empty_searches']));
    }
};
