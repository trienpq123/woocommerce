<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        try {
            // Try to drop the unique index
            Schema::table('product_variant_values', function (Blueprint $table) {
                $table->dropUnique('product_variant_attribute_value_id_unique');
            });
        } catch (\Exception $e) {
            // If the index doesn't exist or can't be dropped (e.g., due to foreign key constraints), do nothing
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            // Try to add the unique index
            Schema::table('product_variant_values', function (Blueprint $table) {
                $table->unique('attribute_value_id', 'product_variant_attribute_value_id_unique');
            });
        } catch (\Exception $e) {
            // If the index already exists, do nothing
        }
    }
};
