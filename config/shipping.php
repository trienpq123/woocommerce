<?php

return [
    'ghn' => [
        'token'            => env('GHN_TOKEN', ''),
        'shop_id'          => env('GHN_SHOP_ID', ''),
        'from_district_id' => env('GHN_FROM_DISTRICT_ID', 1442), // Default: Quận 1, HCM
        'url'              => env('GHN_URL', 'https://dev-online-gateway.ghn.vn/shiip/public-api'),
    ],

    'ghtk' => [
        'token'   => env('GHTK_TOKEN', ''),
        'url'     => env('GHTK_URL', 'https://services.giaohangtietkiem.vn'),
    ],
];
