<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');

            // Gateway: momo, vnpay, cod, bank_transfer
            $table->string('gateway', 20);

            // ID phía gateway trả về (transId của MoMo, vnp_TransactionNo của VNPay)
            $table->string('gateway_transaction_id')->nullable();

            // requestId / orderId gửi lên gateway (để query lại)
            $table->string('request_id')->nullable();

            // Số tiền thực tế gateway xác nhận (đơn vị: VND)
            $table->unsignedBigInteger('amount');

            // pending | paid | failed | refunded
            $table->string('status', 20)->default('pending');

            // resultCode từ gateway (0 = success)
            $table->string('result_code')->nullable();

            // Message từ gateway
            $table->string('message')->nullable();

            // Toàn bộ raw response từ gateway (để audit)
            $table->json('raw_response')->nullable();

            // Loại: create | ipn | query | refund
            $table->string('type', 20)->default('create');

            // IP của gateway khi gọi IPN
            $table->string('gateway_ip')->nullable();

            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index('gateway_transaction_id');
            $table->index('request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
