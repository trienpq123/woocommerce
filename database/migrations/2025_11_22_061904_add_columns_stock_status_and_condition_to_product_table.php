<?php

use App\Enums\ProductCondition;
use App\Enums\ProductStockStatus;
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
        Schema::table('products', function (Blueprint $table) {
            $table->string('stock_status')->default(ProductStockStatus::IN_STOCK);
            $table->string('condition')->default(ProductCondition::FRESH);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('stock_status');
            $table->dropColumn('condition');
        });
    }
};
