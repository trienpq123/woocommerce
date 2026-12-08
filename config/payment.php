<?php

return [
    'vnpay' => [
        'tmn_code' => env('VNPAY_TMN_CODE', ''),
        'security_hash' => env('VNPAY_SECURITY_HASH', ''),
        'url' => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
        'return_url' => env('VNPAY_RETURN_URL', ''),
    ],

    'momo' => [
        'partner_code' => env('MOMO_PARTNER_CODE', ''),
        'access_key' => env('MOMO_ACCESS_KEY', ''),
        'secret_key' => env('MOMO_SECRET_KEY', ''),
        'endpoint' => env('MOMO_ENDPOINT', 'https://test-payment.momo.vn/v2/gateway/api/create'),
        'redirect_url' => env('APP_URL').'/payment/momo/return',
        'ipn_url' => env('APP_URL').'/payment/momo/ipn',
        'request_type' => 'payWithMethod', // hoặc captureWallet
    ],
];
