<?php

return [
    'products' => [
        'shruu' => [
            'name' => 'Shruu.ai',
            'description' => 'AI Platform',
            'logo' => 'assets/images/products/shruu.png',
            'url' => env('SHRUU_APP_URL', 'https://shruu.ai'),
        ],
        'rendreem' => [
            'name' => 'Rendreem',
            'description' => 'AI Film & Video Creation',
            'logo' => 'assets/images/products/rendreem.png',
            'url' => env('RENDREEM_APP_URL', 'https://rendreem.com'),
        ],
    ],
];
