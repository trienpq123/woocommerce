<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * coupon_usages: one usage per (coupon, order), index for the per-user limit lookup and a real FK
 * for user_id (nullable, so deleting a user keeps the usage row for the coupon counters).
 */
return new class extends Migration
{
    /**
     * SQLite rebuilds the table to add a foreign key (see 2026_12_08_200001).
     */
    public $withinTransaction = false;

    public function up(): void
    {
        // Duplicated (coupon, order) rows: keep the oldest. coupons.used_count is not touched.
        $duplicates = DB::table('coupon_usages')
            ->select('coupon_id', 'order_id')
            ->groupBy('coupon_id', 'order_id')
            ->havingRaw('count(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            $keepId = DB::table('coupon_usages')
                ->where('coupon_id', $dup->coupon_id)
                ->where('order_id', $dup->order_id)
                ->min('id');

            DB::table('coupon_usages')
                ->where('coupon_id', $dup->coupon_id)
                ->where('order_id', $dup->order_id)
                ->where('id', '!=', $keepId)
                ->delete();
        }

        // Orphan user ids would make the FK fail.
        DB::table('coupon_usages')
            ->whereNotNull('user_id')
            ->whereNotIn('user_id', DB::table('users')->select('id'))
            ->update(['user_id' => null]);

        Schema::table('coupon_usages', function (Blueprint $table) {
            $table->unique(['coupon_id', 'order_id'], 'coupon_usages_coupon_order_unique');
            $table->index(['coupon_id', 'user_id'], 'coupon_usages_coupon_user_index');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('coupon_usages', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            // MySQL may have dropped the implicit coupon_id FK index in favour of the composite ones,
            // so re-point the coupon FK at a dedicated index before dropping them.
            $table->dropForeign(['coupon_id']);
        });

        Schema::table('coupon_usages', function (Blueprint $table) {
            $table->dropUnique('coupon_usages_coupon_order_unique');
            $table->dropIndex('coupon_usages_coupon_user_index');
            $table->foreign('coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
        });
    }
};
