<?php

namespace App\Services\Payment;

use App\Models\Orders;
use App\Services\Payment\Contract\PaymentInterface;
use App\Services\Payment\Exceptions\PaymentConfigurationException;
use Illuminate\Support\Facades\Log;

class VNPayService implements PaymentInterface
{
    private string $tmnCode;

    private string $hashSecret;

    private string $paymentUrl;

    private string $returnUrl;

    public function __construct()
    {
        $this->tmnCode = (string) config('payment.vnpay.tmn_code', '');
        $this->hashSecret = (string) config('payment.vnpay.security_hash', '');
        $this->paymentUrl = (string) config('payment.vnpay.url', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
        $this->returnUrl = (string) config('payment.vnpay.return_url', '');
    }

    /**
     * @throws PaymentConfigurationException when a credential is empty (an empty HMAC key makes signatures forgeable)
     */
    private function assertConfigured(): void
    {
        foreach (['tmn_code' => $this->tmnCode, 'security_hash' => $this->hashSecret] as $key => $value) {
            if (trim($value) === '') {
                throw PaymentConfigurationException::missing('vnpay', $key);
            }
        }
    }

    /**
     * Tạo URL thanh toán VNPay
     */
    public function buildPaymentUrl(Orders $order): string
    {
        $this->assertConfigured();

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $this->tmnCode,
            'vnp_Amount' => $order->payableAmount() * 100,
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $this->txnRefFor($order),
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
        $this->assertConfigured();

        $secureHash = $data['vnp_SecureHash'] ?? '';
        if (! is_string($secureHash) || $secureHash === '') {
            return false;
        }

        $verifyData = collect($data)
            ->filter(fn ($v, $k) => is_string($k) && str_starts_with($k, 'vnp_'))
            ->except(['vnp_SecureHash', 'vnp_SecureHashType'])
            ->filter(fn ($v) => $v !== '' && $v !== null)
            ->sortKeys()
            ->toArray();

        $hashData = http_build_query($verifyData, '', '&', PHP_QUERY_RFC3986);
        $computed = hash_hmac('sha512', $hashData, $this->hashSecret);

        return hash_equals($computed, strtolower($secureHash));
    }

    /**
     * Handle a VNPay IPN end to end. Response codes follow the VNPay spec:
     * 00 ok, 01 order not found, 02 already confirmed, 04 invalid amount, 97 invalid signature, 99 other error.
     *
     * @return array{RspCode:string, Message:string}
     */
    public function handleIpn(array $data): array
    {
        try {
            if (! $this->verifySignature($data)) {
                return ['RspCode' => '97', 'Message' => 'Invalid signature'];
            }
        } catch (PaymentConfigurationException $e) {
            Log::critical('[VNPay IPN] '.$e->getMessage());

            return ['RspCode' => '99', 'Message' => 'Unknown error'];
        }

        $order = $this->findOrderByTxnRef((string) ($data['vnp_TxnRef'] ?? ''));

        if (! $order) {
            return ['RspCode' => '01', 'Message' => 'Order not found'];
        }

        return match ($this->applyIpn($order, $data, 'ipn')) {
            PaymentStateResult::PAID, PaymentStateResult::FAILED => ['RspCode' => '00', 'Message' => 'Confirm Success'],
            PaymentStateResult::AMOUNT_MISMATCH => ['RspCode' => '04', 'Message' => 'Invalid amount'],
            PaymentStateResult::ORDER_NOT_FOUND => ['RspCode' => '01', 'Message' => 'Order not found'],
            default => ['RspCode' => '02', 'Message' => 'Order already confirmed'],
        };
    }

    /**
     * Apply an already verified VNPay result (IPN or return) to the order.
     */
    public function applyIpn(Orders $order, array $data, string $type = 'ipn'): PaymentStateResult
    {
        $state = app(PaymentStateService::class);
        $responseCode = (string) ($data['vnp_ResponseCode'] ?? '');
        $transactionStatus = $data['vnp_TransactionStatus'] ?? '00';
        $txnId = isset($data['vnp_TransactionNo']) ? (string) $data['vnp_TransactionNo'] : null;

        // vnp_Amount is VND * 100; a value that is not a whole VND amount can never match.
        $rawAmount = (int) ($data['vnp_Amount'] ?? 0);
        $amount = $rawAmount % 100 === 0 ? intdiv($rawAmount, 100) : -1;

        $result = $responseCode === '00' && $transactionStatus === '00'
            ? $state->markPaid($order, 'vnpay', $txnId, $amount, $data, $type)
            : $state->markFailed($order, 'vnpay', $txnId, $amount, $data, $responseCode, 'Thanh toán thất bại', $type);

        Log::info('[VNPay] Callback applied', ['order' => $order->id, 'type' => $type, 'responseCode' => $responseCode, 'result' => $result->value]);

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
     * Return URL check: valid signature and the TxnRef belongs to exactly this order.
     */
    public function verifyReturnFor(Orders $order, array $data): bool
    {
        return $this->verifySignature($data)
            && hash_equals($this->txnRefFor($order), (string) ($data['vnp_TxnRef'] ?? ''));
    }

    /**
     * TxnRef format: HSN-YYYYMMDD-XXXXXX (created date + zero padded order id).
     */
    public function txnRefFor(Orders $order): string
    {
        return 'HSN-'.date('Ymd', strtotime($order->created_at)).'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Resolve the order of a TxnRef; the whole reference must match (not only the id suffix).
     */
    public function findOrderByTxnRef(string $txnRef): ?Orders
    {
        $orderId = $this->parseOrderId($txnRef);
        $order = $orderId ? Orders::find($orderId) : null;

        return $order && hash_equals($this->txnRefFor($order), $txnRef) ? $order : null;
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
