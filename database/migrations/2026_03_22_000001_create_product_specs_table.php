<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_specs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->string('spec_key');          // e.g. "screen", "cpu", "ram"
            $table->string('spec_label');        // e.g. "Màn hình", "Chip xử lý"
            $table->text('spec_value')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'spec_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_specs');
    }
};
