<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Services\Payment\Contract\PaymentInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MoMoService implements PaymentInterface
{
    private string $partnerCode;

    private string $accessKey;

    private string $secretKey;

    private string $endpoint;

    private string $redirectUrl;

    private string $ipnUrl;

    public function __construct()
    {
        $this->partnerCode = config('payment.momo.partner_code', 'MOMO');
        $this->accessKey = config('payment.momo.access_key', 'F8BBA842ECF85');
        $this->secretKey = config('payment.momo.secret_key', 'K951B6PE1waDMi640xX08PD3vg6EkVlz');
        $this->endpoint = config('payment.momo.endpoint', 'https://test-payment.momo.vn/v2/gateway/api/create');
        $this->redirectUrl = config('payment.momo.redirect_url', url('/payment/momo/return'));
        $this->ipnUrl = config('payment.momo.ipn_url', url('/payment/momo/ipn'));
    }

    /**
     * Tạo URL thanh toán MoMo
     */
    public function buildPaymentUrl(Orders $order): string
    {
        $requestId = $order->order_number.'_'.time();
        $amount = (int) $order->total;
        $orderInfo = 'Thanh toan don hang #'.strtoupper(substr($order->order_number, 0, 8));

        $rawHash = implode('&', [
            'accessKey='.$this->accessKey,
            'amount='.$amount,
            'extraData=',
            'ipnUrl='.$this->ipnUrl,
            'orderId='.$order->order_number,
            'orderInfo='.$orderInfo,
            'partnerCode='.$this->partnerCode,
            'redirectUrl='.$this->redirectUrl,
            'requestId='.$requestId,
            'requestType=payWithMethod',
        ]);

        $signature = hash_hmac('sha256', $rawHash, $this->secretKey);

        $payload = [
            'partnerCode' => $this->partnerCode,
            'accessKey' => $this->accessKey,
            'requestId' => $requestId,
            'amount' => $amount,
            'orderId' => $order->order_number,
            'orderInfo' => $orderInfo,
            'redirectUrl' => $this->redirectUrl,
            'ipnUrl' => $this->ipnUrl,
            'extraData' => '',
            'requestType' => 'payWithMethod',
            'signature' => $signature,
            'lang' => 'vi',
        ];

        Log::info('[MoMo] Creating payment', ['order' => $order->order_number, 'amount' => $amount]);

        try {
            $response = Http::timeout(30)->post($this->endpoint, $payload);
            $result = $response->json() ?? [];

            // Lưu transaction record
            PaymentTransaction::create([
                'order_id' => $order->id,
                'gateway' => 'momo',
                'request_id' => $requestId,
                'amount' => $amount,
                'status' => 'pending',
                'result_code' => $result['resultCode'] ?? null,
                'message' => $result['message'] ?? null,
                'raw_response' => $result,
                'type' => 'create',
            ]);

            if (isset($result['resultCode']) && $result['resultCode'] === 0) {
                Log::info('[MoMo] Payment created', ['payUrl' => $result['payUrl'] ?? 'N/A']);

                return $result['payUrl'] ?? '';
            }

            Log::warning('[MoMo] Payment failed', ['resultCode' => $result['resultCode'] ?? 'N/A']);

            return '';
        } catch (\Throwable $e) {
            Log::error('[MoMo] HTTP error', ['error' => $e->getMessage()]);

            return '';
        }
    }

    /**
     * Verify HMAC signature từ MoMo callback
     */
    public function verifySignature(array $data): bool
    {
        $rawHash = implode('&', [
            'accessKey='.$this->accessKey,
            'amount='.($data['amount'] ?? ''),
            'extraData='.($data['extraData'] ?? ''),
            'message='.($data['message'] ?? ''),
            'orderId='.($data['orderId'] ?? ''),
            'orderInfo='.($data['orderInfo'] ?? ''),
            'orderType='.($data['orderType'] ?? ''),
            'partnerCode='.($data['partnerCode'] ?? ''),
            'payType='.($data['payType'] ?? ''),
            'requestId='.($data['requestId'] ?? ''),
            'responseTime='.($data['responseTime'] ?? ''),
            'resultCode='.($data['resultCode'] ?? ''),
            'transId='.($data['transId'] ?? ''),
        ]);

        $expected = hash_hmac('sha256', $rawHash, $this->secretKey);
        $received = $data['signature'] ?? '';

        return hash_equals($expected, $received);
    }

    /**
     * Xử lý thanh toán IPN (chạy trong queue)
     */
    public function processIpnPayment(Orders $order, array $data): void
    {
        $resultCode = (int) ($data['resultCode'] ?? -1);
        $isPaid = $resultCode === 0;
        $txStatus = $isPaid ? 'paid' : 'failed';

        // Kiểm tra đã xử lý chưa (idempotency)
        $alreadyPaid = $order->paymentTransactions()
            ->where('gateway', 'momo')
            ->where('status', 'paid')
            ->exists();

        if ($alreadyPaid) {
            Log::info('[MoMo] IPN already processed', ['order' => $order->id]);

            return;
        }

        // Lưu transaction
        PaymentTransaction::create([
            'order_id' => $order->id,
            'gateway' => 'momo',
            'gateway_transaction_id' => $data['transId'] ?? null,
            'request_id' => $data['requestId'] ?? null,
            'amount' => $data['amount'] ?? 0,
            'status' => $txStatus,
            'result_code' => $resultCode,
            'message' => $data['message'] ?? null,
            'raw_response' => $data,
            'type' => 'ipn',
        ]);

        // Update order
        $order->update([
            'payment_status' => $isPaid ? PaymentStatus::CONFIRM->value : PaymentStatus::CANCELLED->value,
            'status' => $isPaid ? OrderStatus::PROCESS->value : OrderStatus::CANCEL->value,
        ]);

        Log::info('[MoMo] IPN processed', [
            'order' => $order->id,
            'status' => $txStatus,
            'resultCode' => $resultCode,
        ]);
    }

    /**
     * Query trạng thái giao dịch (fallback khi IPN chưa về)
     */
    public function queryTransaction(Orders $order): array
    {
        $requestId = $order->order_number.'_query_'.time();

        $rawHash = implode('&', [
            'accessKey='.$this->accessKey,
            'orderId='.$order->order_number,
            'partnerCode='.$this->partnerCode,
            'requestId='.$requestId,
        ]);

        $signature = hash_hmac('sha256', $rawHash, $this->secretKey);

        try {
            $queryEndpoint = str_replace('/create', '/query', $this->endpoint);

            $response = Http::timeout(10)->post($queryEndpoint, [
                'partnerCode' => $this->partnerCode,
                'accessKey' => $this->accessKey,
                'requestId' => $requestId,
                'orderId' => $order->order_number,
                'signature' => $signature,
                'lang' => 'vi',
            ]);

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            return ['resultCode' => -1, 'message' => $e->getMessage()];
        }
    }
}
