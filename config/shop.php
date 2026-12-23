<?php

return [

    // Kargo her satıcı için ayrı hesaplanır (TL).
    'shipping' => [
        'fee' => 49.90,
        'free_from' => 300,
    ],

    // iyzico: gerçek ödeme sayfası (sandbox veya canlı). simulator: para çekmeyen deneme ekranı.
    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'iyzico'),
        'iyzico' => [
            'api_key' => env('IYZICO_API_KEY', ''),
            'secret_key' => env('IYZICO_SECRET_KEY', ''),
            'base_url' => env('IYZICO_BASE_URL', 'https://sandbox-api.iyzipay.com'),
        ],
    ],

];
