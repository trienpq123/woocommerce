<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('full_name');
            $table->string('phone', 20);
            $table->string('province_code', 10)->nullable();
            $table->string('province_name')->nullable();
            $table->string('district_code', 10)->nullable();
            $table->string('district_name')->nullable();
            $table->string('ward_code', 10)->nullable();
            $table->string('ward_name')->nullable();
            $table->string('address_detail');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};
