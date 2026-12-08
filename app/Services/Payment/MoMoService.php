<?php

namespace App\Services\Payment;

use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Services\Payment\Contract\PaymentInterface;
use App\Services\Payment\Exceptions\PaymentConfigurationException;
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
        // No hardcoded fallback credentials: an empty value fails loudly in assertConfigured().
        $this->partnerCode = (string) config('payment.momo.partner_code', '');
        $this->accessKey = (string) config('payment.momo.access_key', '');
        $this->secretKey = (string) config('payment.momo.secret_key', '');
        $this->endpoint = (string) config('payment.momo.endpoint', 'https://test-payment.momo.vn/v2/gateway/api/create');
        $this->redirectUrl = (string) (config('payment.momo.redirect_url') ?: url('/payment/momo/return'));
        $this->ipnUrl = (string) (config('payment.momo.ipn_url') ?: url('/payment/momo/ipn'));
    }

    /**
     * @throws PaymentConfigurationException when a credential is empty (an empty HMAC key makes signatures forgeable)
     */
    private function assertConfigured(): void
    {
        foreach (['partner_code' => $this->partnerCode, 'access_key' => $this->accessKey, 'secret_key' => $this->secretKey] as $key => $value) {
            if (trim($value) === '') {
                throw PaymentConfigurationException::missing('momo', $key);
            }
        }
    }

    /**
     * Tạo URL thanh toán MoMo
     */
    public function buildPaymentUrl(Orders $order): string
    {
        $this->assertConfigured();

        $requestId = $order->order_number.'_'.time();
        $amount = $order->payableAmount();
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
        $this->assertConfigured();

        $received = $data['signature'] ?? '';
        if (! is_string($received) || $received === '') {
            return false;
        }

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

        return hash_equals($expected, $received);
    }

    /**
     * Handle a MoMo IPN request end to end (signature, order lookup, state transition).
     *
     * @return array{0:int, 1:string} [HTTP status, message]
     */
    public function handleIpn(array $data): array
    {
        try {
            if (! $this->verifySignature($data)) {
                Log::warning('[MoMo IPN] Invalid signature', ['orderId' => $data['orderId'] ?? '']);

                return [400, 'Invalid signature'];
            }
        } catch (PaymentConfigurationException $e) {
            Log::critical('[MoMo IPN] '.$e->getMessage());

            return [400, 'Gateway not configured'];
        }

        $order = Orders::query()->where('order_number', (string) ($data['orderId'] ?? ''))->first();

        if (! $order) {
            Log::warning('[MoMo IPN] Order not found', ['orderId' => $data['orderId'] ?? '']);

            return [400, 'Order not found'];
        }

        return match ($this->applyIpn($order, $data, 'ipn')) {
            PaymentStateResult::PAID, PaymentStateResult::FAILED => [200, 'OK'],
            PaymentStateResult::AMOUNT_MISMATCH => [400, 'Invalid amount'],
            PaymentStateResult::ORDER_NOT_FOUND => [400, 'Order not found'],
            default => [200, 'Already processed'],
        };
    }

    /**
     * Apply an already verified MoMo result (IPN, return or query) to the order.
     */
    public function applyIpn(Orders $order, array $data, string $type = 'ipn'): PaymentStateResult
    {
        $state = app(PaymentStateService::class);
        $resultCode = (int) ($data['resultCode'] ?? -1);
        $txnId = isset($data['transId']) ? (string) $data['transId'] : null;
        $amount = (int) ($data['amount'] ?? 0);

        $result = $resultCode === 0
            ? $state->markPaid($order, 'momo', $txnId, $amount, $data, $type)
            : $state->markFailed($order, 'momo', $txnId, $amount, $data, (string) $resultCode, $data['message'] ?? null, $type);

        Log::info('[MoMo] Callback applied', ['order' => $order->id, 'type' => $type, 'resultCode' => $resultCode, 'result' => $result->value]);

        return $result;
    }

    /**
     * Interface entry point used by ProcessIPNJob; the signature must already be verified.
     */
    public function processIpnPayment(Orders $order, array $data): void
    {
        $this->applyIpn($order, $data, 'ipn');
    }

    /**
     * Query trạng thái giao dịch (fallback khi IPN chưa về)
     */
    public function queryTransaction(Orders $order): array
    {
        $this->assertConfigured();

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
