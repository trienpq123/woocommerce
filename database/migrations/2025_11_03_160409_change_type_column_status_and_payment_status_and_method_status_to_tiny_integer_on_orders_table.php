<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TypePaymentMethod;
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
        Schema::table('orders', function (Blueprint $table) {
            $table->tinyInteger('status')->default(OrderStatus::PROCESS)->change();
            $table->tinyInteger('payment_status')->default(PaymentStatus::PROCESS)->change();
            $table->tinyInteger('payment_method')->default(TypePaymentMethod::CASH)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', OrderStatus::cases())->default(OrderStatus::PROCESS)->change();
            $table->enum('payment_status', PaymentStatus::cases())->default(PaymentStatus::PROCESS)->change();
            $table->enum('payment_method', TypePaymentMethod::cases())->default(TypePaymentMethod::CASH)->change();
        });
    }
};
