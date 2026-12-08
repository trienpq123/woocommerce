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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('address');
            $table->enum('status', array_column(OrderStatus::cases(), 'value'))->default(OrderStatus::PROCESS);
            $table->enum('payment_method', array_column(TypePaymentMethod::cases(), 'value'))->default(TypePaymentMethod::CASH);
            $table->enum('payment_status', array_column(PaymentStatus::cases(), 'value'))->default(PaymentStatus::PROCESS);
            $table->string('sub_total')->nullable();
            $table->string('total')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
