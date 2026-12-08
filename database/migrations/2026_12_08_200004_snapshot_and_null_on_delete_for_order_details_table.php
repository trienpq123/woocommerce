<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ARCH-03: deleting a product or a variant must not delete order history.
 *
 * - product_id becomes nullable; both product FKs switch from CASCADE to SET NULL.
 * - product_name / variant_name keep a snapshot of what was sold, backfilled from current data.
 */
return new class extends Migration
{
    /**
     * SQLite rebuilds the table to change columns / foreign keys (see 2026_12_08_200001).
     */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->string('product_name')->nullable()->after('product_variant_id');
            $table->string('variant_name')->nullable()->after('product_name');
        });

        $this->backfillSnapshots();

        Schema::table('order_details', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropForeign(['product_variant_id']);
        });

        Schema::table('order_details', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
            $table->foreign('product_variant_id')->references('id')->on('product_variants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropForeign(['product_variant_id']);
        });

        // Rows whose product was deleted cannot get a product_id back; keep the column nullable then.
        $canRestoreNotNull = ! DB::table('order_details')->whereNull('product_id')->exists();

        Schema::table('order_details', function (Blueprint $table) use ($canRestoreNotNull) {
            if ($canRestoreNotNull) {
                $table->unsignedBigInteger('product_id')->nullable(false)->change();
            }
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('product_variant_id')->references('id')->on('product_variants')->cascadeOnDelete();
        });

        Schema::table('order_details', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'variant_name']);
        });
    }

    private function backfillSnapshots(): void
    {
        DB::table('order_details')
            ->join('products', 'products.id', '=', 'order_details.product_id')
            ->select('order_details.id', 'products.title')
            ->orderBy('order_details.id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('order_details')->where('id', $row->id)->update(['product_name' => $row->title]);
                }
            });

        // Same format as ProductVariants::getNameAttribute(): values sorted by "attribute|value", " / ".
        $variantIds = DB::table('order_details')->whereNotNull('product_variant_id')->distinct()->pluck('product_variant_id');

        foreach ($variantIds->chunk(500) as $chunk) {
            $names = DB::table('product_variant_values')
                ->join('attribute_values', 'attribute_values.id', '=', 'product_variant_values.attribute_value_id')
                ->leftJoin('attributes', 'attributes.id', '=', 'attribute_values.attribute_id')
                ->whereIn('product_variant_values.product_variant_id', $chunk->all())
                ->select('product_variant_values.product_variant_id', 'attribute_values.id as value_id', 'attribute_values.name as value_name', 'attributes.name as attribute_name')
                ->get()
                ->groupBy('product_variant_id')
                ->map(fn ($values) => $values
                    ->unique('value_id')
                    ->sortBy(fn ($v) => ($v->attribute_name ?? '').'|'.$v->value_name)
                    ->pluck('value_name')
                    ->implode(' / '));

            foreach ($names as $variantId => $name) {
                if ($name !== '') {
                    DB::table('order_details')->where('product_variant_id', $variantId)->update(['variant_name' => $name]);
                }
            }
        }
    }
};
