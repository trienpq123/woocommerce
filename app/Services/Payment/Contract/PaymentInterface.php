<?php

namespace App\Services\Payment\Contract;

use App\Models\Orders;

interface PaymentInterface
{
    /**
     * Tạo URL thanh toán (redirect sang gateway)
     */
    public function buildPaymentUrl(Orders $order): string;

    /**
     * Verify chữ ký từ gateway callback
     */
    public function verifySignature(array $data): bool;

    /**
     * Xử lý thanh toán sau khi verify thành công (chạy trong queue)
     */
    public function processIpnPayment(Orders $order, array $data): void;
}
