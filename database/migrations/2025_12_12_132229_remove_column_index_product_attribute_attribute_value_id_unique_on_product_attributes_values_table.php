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
            // Check if the table exists before trying to modify it
            if (Schema::hasTable('product_attributes_values')) {
                Schema::table('product_attributes_values', function (Blueprint $table) {
                    $table->dropUnique(['product_id', 'attribute_id', 'attribute_value_id']);
                });
            }
        } catch (\Exception $e) {
            // If the table or index doesn't exist, do nothing
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            // Check if the table exists before trying to modify it
            if (Schema::hasTable('product_attributes_values')) {
                Schema::table('product_attributes_values', function (Blueprint $table) {
                    $table->unique(['product_id', 'attribute_id', 'attribute_value_id'], 'product_attribute_attribute_value_id_unique');
                });
            }
        } catch (\Exception $e) {
            // If the table or index doesn't exist, do nothing
        }
    }
};
