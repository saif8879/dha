<?php

/*
 * The product switcher that opens from the Dhanode logo on the website pages: home, pricing and contact
 * (resources/js/website/components/ProductSwitcher.jsx).
 * Products are listed in this order. 'current' names the product these pages belong to: the switcher marks it.
 * A url is either a full http(s) address, which opens in a new tab, or a path on this site that starts with "/".
 * Anything else shows the product as "Unavailable".
 */
return [
    'current' => 'dhanode',

    'products' => [
        'dhanode' => [
            'name' => 'Dhanode',
            'description' => 'AI WhatsApp CRM',
            'logo' => 'assets/images/logo-mark.png?v=2', // ?v=2 is the same cache-busting tag the top bar uses
            'url' => '/',
        ],
        'shruu' => [
            'name' => 'Shruu AI',
            'description' => 'AI Workspace',
            'logo' => 'assets/images/products/shruu.png',
            'url' => env('SHRUU_APP_URL', 'https://shruu.ai'),
        ],
        'rendreem' => [
            'name' => 'Rendreem',
            'description' => 'AI Media & Creative Platform',
            'logo' => 'assets/images/products/rendreem.png',
            'url' => env('RENDREEM_APP_URL', 'https://rendreem.com'),
        ],
    ],
];
