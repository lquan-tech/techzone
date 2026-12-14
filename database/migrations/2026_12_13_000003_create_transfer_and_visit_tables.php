<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 100)->unique();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('order_code', 30)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('outcome', 30)->index();
            $table->string('resolution')->nullable();
            $table->timestamps();
        });
        Schema::create('store_visits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->timestamp('created_at')->index();
            $table->timestamp('cart_at')->nullable();
            $table->timestamp('checkout_at')->nullable();
            $table->timestamp('ordered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_visits');
        Schema::dropIfExists('bank_transfers');
    }
};
