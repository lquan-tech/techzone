<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Account carts must never be retrieved by a guest session.
        DB::table('carts')->whereNotNull('user_id')->whereNotNull('session_id')->update(['session_id' => null]);

        foreach (['user_id', 'session_id'] as $owner) {
            $duplicates = DB::table('carts')->whereNotNull($owner)
                ->groupBy($owner)->havingRaw('count(*) > 1')->pluck($owner);

            foreach ($duplicates as $value) {
                DB::transaction(function () use ($owner, $value) {
                    $ids = DB::table('carts')->where($owner, $value)->orderBy('id')->lockForUpdate()->pluck('id');
                    $primary = $ids->shift();
                    $lines = DB::table('cart_items')->whereIn('cart_id', $ids)->orderBy('id')->lockForUpdate()->get();
                    foreach ($lines as $line) {
                        $existing = DB::table('cart_items')->where('cart_id', $primary)
                            ->where('product_id', $line->product_id)->where('variant', $line->variant)
                            ->lockForUpdate()->first();
                        if ($existing) {
                            DB::table('cart_items')->where('id', $existing->id)->increment('quantity', $line->quantity);
                            DB::table('cart_items')->where('id', $line->id)->delete();
                        } else {
                            DB::table('cart_items')->where('id', $line->id)->update(['cart_id' => $primary]);
                        }
                    }
                    DB::table('carts')->whereIn('id', $ids)->delete();
                }, 3);
            }

            // firstOrCreate can now recover if a second request wins the INSERT.
            if (! Schema::hasIndex('carts', [$owner], 'unique')) {
                Schema::table('carts', fn (Blueprint $table) => $table->unique($owner));
            }
        }
    }

    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique(['session_id']);
            $table->dropUnique(['user_id']);
        });
    }
};
