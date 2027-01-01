<?php

/*
| Gateway credentials have no fallback: the services throw PaymentConfigurationException
| when a secret is empty instead of signing/verifying with an empty HMAC key.
*/
return [
    /*
    | IPN is the only source that confirms a payment. When true, the browser return URLs
    | (VNPay success, MoMo return) and the MoMo status poll may also confirm the order, after
    | the same checks (signature, TxnRef/orderId of this order, amount). Meant for local dev
    | where the gateway cannot reach the IPN URL. Keep false in production.
    */
    'confirm_on_return' => (bool) env('PAYMENT_CONFIRM_ON_RETURN', false),

    // Explicit opt-in: never advertise or invoke a payment gateway by default.
    'enabled_methods' => array_values(array_filter(array_map(fn ($method) => strtolower(trim($method)), explode(',', (string) env('PAYMENT_ENABLED_METHODS', 'cod'))))),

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
