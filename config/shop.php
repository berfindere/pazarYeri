<?php

return [

    // Kargo her satıcı için ayrı hesaplanır (TL).
    'shipping' => [
        'fee' => 49.90,
        'free_from' => 300,
    ],

    // Kapalıyken yeni üyeler e-posta doğrulamadan alışveriş yapar (e-posta gönderemeyen sunucular için).
    'email_verification' => (bool) env('EMAIL_VERIFICATION', true),

    // Örnek verideki hesapların şifresi. Canlıda DEMO_PASSWORD ile verilir.
    'demo_password' => env('DEMO_PASSWORD', env('APP_ENV') === 'production' ? null : 'password'),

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
