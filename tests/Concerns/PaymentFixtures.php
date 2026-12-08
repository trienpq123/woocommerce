<?php

namespace Tests\Concerns;

use App\Models\Orders;

/**
 * Ký payload MoMo/VNPay giống cách gateway thật ký, dùng cho test IPN/return.
 */
trait PaymentFixtures
{
    protected const MOMO_ACCESS = 'TEST_ACCESS_KEY';

    protected const MOMO_SECRET = 'TEST_SECRET_KEY';

    protected const MOMO_PARTNER = 'MOMO_TEST';

    protected const VNPAY_SECRET = 'TEST_VNPAY_SECRET';

    protected function configureGateways(): void
    {
        config([
            'payment.momo.partner_code' => self::MOMO_PARTNER,
            'payment.momo.access_key' => self::MOMO_ACCESS,
            'payment.momo.secret_key' => self::MOMO_SECRET,
            'payment.vnpay.tmn_code' => 'TESTTMN',
            'payment.vnpay.security_hash' => self::VNPAY_SECRET,
        ]);
    }

    protected function signedMomoIpn(Orders $order, int $amount, int $resultCode = 0, string $secret = self::MOMO_SECRET, array $override = []): array
    {
        $data = array_merge([
            'partnerCode' => self::MOMO_PARTNER,
            'orderId' => $order->order_number,
            'requestId' => $order->order_number.'_req',
            'amount' => $amount,
            'orderInfo' => 'Test order',
            'orderType' => 'momo_wallet',
            'transId' => 'TRANS_'.$order->id,
            'resultCode' => $resultCode,
            'message' => $resultCode === 0 ? 'Successful.' : 'Failed.',
            'payType' => 'qr',
            'responseTime' => 1700000000000,
            'extraData' => '',
        ], $override);

        $raw = implode('&', [
            'accessKey='.self::MOMO_ACCESS,
            'amount='.$data['amount'],
            'extraData='.$data['extraData'],
            'message='.$data['message'],
            'orderId='.$data['orderId'],
            'orderInfo='.$data['orderInfo'],
            'orderType='.$data['orderType'],
            'partnerCode='.$data['partnerCode'],
            'payType='.$data['payType'],
            'requestId='.$data['requestId'],
            'responseTime='.$data['responseTime'],
            'resultCode='.$data['resultCode'],
            'transId='.$data['transId'],
        ]);
        $data['signature'] = hash_hmac('sha256', $raw, $secret);

        return $data;
    }

    protected function vnpayTxnRef(Orders $order): string
    {
        return 'HSN-'.date('Ymd', strtotime($order->created_at)).'-'.str_pad($order->id, 6, '0', STR_PAD_LEFT);
    }

    /** Payload VNPay (IPN hoặc return) đã ký. $amountVnd là số tiền VND (chưa nhân 100). */
    protected function signedVnpay(string $txnRef, int $amountVnd, string $responseCode = '00', string $secret = self::VNPAY_SECRET): array
    {
        $params = [
            'vnp_Amount' => $amountVnd * 100,
            'vnp_BankCode' => 'NCB',
            'vnp_OrderInfo' => 'Thanh toan don hang',
            'vnp_ResponseCode' => $responseCode,
            'vnp_TmnCode' => 'TESTTMN',
            'vnp_TransactionNo' => '1400'.crc32($txnRef),
            'vnp_TxnRef' => $txnRef,
        ];
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params, '', '&', PHP_QUERY_RFC3986), $secret);

        return $params;
    }
}
