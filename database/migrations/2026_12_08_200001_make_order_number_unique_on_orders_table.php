<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ARCH-11: orders.order_number must be present and unique.
 *
 * Existing NULL/empty numbers get a deterministic legacy number, duplicates keep the number on the
 * oldest row (lowest id) and the others get a "-D{id}" suffix. Then the column becomes NOT NULL + unique.
 */
return new class extends Migration
{
    /**
     * SQLite rebuilds the table to change a column; the rebuild drops `orders`, which would fire the
     * ON DELETE CASCADE of child tables unless foreign keys are switched off, and that pragma is a
     * no-op inside a transaction.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        $this->backfill();

        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_number')->nullable(false)->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasIndex('orders', 'orders_order_number_index')) {
                // Redundant once the unique index exists.
                $table->dropIndex('orders_order_number_index');
            }
            $table->unique('order_number', 'orders_order_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_order_number_unique');
            $table->index('order_number', 'orders_order_number_index');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_number')->nullable()->change();
        });
    }

    private function backfill(): void
    {
        DB::table('orders')
            ->where(fn ($q) => $q->whereNull('order_number')->orWhere('order_number', ''))
            ->orderBy('id')
            ->select('id')
            ->each(function ($row) {
                $this->assign($row->id, 'ORD-LEGACY-'.str_pad((string) $row->id, 8, '0', STR_PAD_LEFT));
            });

        $duplicates = DB::table('orders')
            ->select('order_number')
            ->groupBy('order_number')
            ->havingRaw('count(*) > 1')
            ->pluck('order_number');

        foreach ($duplicates as $number) {
            DB::table('orders')
                ->where('order_number', $number)
                ->orderBy('id')
                ->pluck('id')
                ->slice(1) // the oldest row keeps the original number
                ->each(fn ($id) => $this->assign($id, $number.'-D'.$id));
        }
    }

    private function assign(int $id, string $candidate): void
    {
        $number = $candidate;
        while (DB::table('orders')->where('order_number', $number)->where('id', '!=', $id)->exists()) {
            $number = $candidate.'-'.strtoupper(bin2hex(random_bytes(3)));
        }

        DB::table('orders')->where('id', $id)->update(['order_number' => $number]);
    }
};
