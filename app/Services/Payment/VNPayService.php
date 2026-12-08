<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Services\Payment\Contract\PaymentInterface;
use Illuminate\Support\Facades\Log;

class VNPayService implements PaymentInterface
{
    private string $tmnCode;
    private string $hashSecret;
    private string $paymentUrl;
    private string $returnUrl;

    public function __construct()
    {
        $this->tmnCode = config('payment.vnpay.tmn_code', '');
        $this->hashSecret = config('payment.vnpay.security_hash', '');
        $this->paymentUrl = config('payment.vnpay.url', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
        $this->returnUrl = config('payment.vnpay.return_url', '');
    }

    /**
     * Tạo URL thanh toán VNPay
     */
    public function buildPaymentUrl(Orders $order): string
    {
        $txnRef = 'HSN-'.date('Ymd', strtotime($order->created_at)).'-'.str_pad($order->id, 6, '0', STR_PAD_LEFT);

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $this->tmnCode,
            'vnp_Amount' => (int) ($order->total * 100),
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $txnRef,
            'vnp_OrderInfo' => 'Thanh toan don hang #'.$order->id,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => $this->returnUrl ?: route('payment.success', $order->id),
            'vnp_IpAddr' => request()->ip(),
            'vnp_CreateDate' => date('YmdHis'),
            'vnp_ExpireDate' => date('YmdHis', strtotime('+30 minutes +7 hours', strtotime(date('Y-m-d H:i:s', time())))),
        ];

        ksort($params);

        $hashData = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $params['vnp_SecureHash'] = hash_hmac('sha512', $hashData, $this->hashSecret);

        return $this->paymentUrl.'?'.http_build_query($params);
    }

    /**
     * Verify HMAC signature từ VNPay callback
     */
    public function verifySignature(array $data): bool
    {
        if (empty($data['vnp_SecureHash'])) {
            return false;
        }

        $secureHash = $data['vnp_SecureHash'];

        $verifyData = collect($data)
            ->except(['vnp_SecureHash', 'vnp_SecureHashType'])
            ->filter(fn ($v) => $v !== '' && $v !== null)
            ->sortKeys()
            ->toArray();

        $hashData = http_build_query($verifyData, '', '&', PHP_QUERY_RFC3986);
        $computed = hash_hmac('sha512', $hashData, $this->hashSecret);

        return hash_equals($computed, $secureHash);
    }

    /**
     * Xử lý thanh toán IPN (chạy trong queue)
     */
    public function processIpnPayment(Orders $order, array $data): void
    {
        $responseCode = $data['vnp_ResponseCode'] ?? '';
        $isPaid = $responseCode === '00';
        $txStatus = $isPaid ? 'paid' : 'failed';

        // Kiểm tra đã xử lý chưa
        if ($order->payment_status === PaymentStatus::CONFIRM) {
            Log::info('[VNPay] IPN already processed', ['order' => $order->id]);
            return;
        }

        // Verify số tiền
        $receivedAmount = (int) ($data['vnp_Amount'] ?? 0);
        $expectedAmount = (int) ($order->total * 100);
        if ($receivedAmount !== $expectedAmount) {
            Log::warning('[VNPay] IPN amount mismatch', [
                'expected' => $expectedAmount,
                'received' => $receivedAmount,
            ]);
            throw new \Exception('Amount mismatch');
        }

        // Lưu transaction
        PaymentTransaction::create([
            'order_id' => $order->id,
            'gateway' => 'vnpay',
            'gateway_transaction_id' => $data['vnp_TransactionNo'] ?? null,
            'request_id' => $data['vnp_TxnRef'] ?? null,
            'amount' => $receivedAmount / 100,
            'status' => $txStatus,
            'result_code' => $responseCode,
            'message' => $data['vnp_OrderInfo'] ?? null,
            'raw_response' => $data,
            'type' => 'ipn',
        ]);

        // Update order
        $order->update([
            'payment_status' => $isPaid ? PaymentStatus::CONFIRM->value : PaymentStatus::CANCELLED->value,
            'status' => $isPaid ? OrderStatus::PROCESS->value : OrderStatus::CANCEL->value,
        ]);

        Log::info('[VNPay] IPN processed', [
            'order' => $order->id,
            'status' => $txStatus,
        ]);
    }

    /**
     * Parse order ID từ txnRef (format: HSN-YYYYMMDD-XXXXXX)
     */
    public function parseOrderId(string $txnRef): ?int
    {
        $parts = explode('-', $txnRef);
        if (count($parts) >= 3) {
            return (int) ltrim(end($parts), '0') ?: null;
        }
        return null;
    }
}
