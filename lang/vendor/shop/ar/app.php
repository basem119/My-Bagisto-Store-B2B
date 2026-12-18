<?php

/**
 * BagHub Arabic overrides for the Bagisto shop package (`shop::app.*`).
 *
 * Laravel merges this file over packages/Webkul/Shop/src/Resources/lang/ar/app.php,
 * so only keys that ship untranslated (still English) upstream belong here.
 */
return [
    'layouts' => [
        'rma' => 'المرتجعات',
    ],

    'rma' => [
        'customer' => [
            'menu-name' => 'المرتجعات',
            'title' => 'المرتجعات',
        ],
        'guest' => [
            'view' => ['title' => 'المرتجعات'],
            'create' => ['title' => 'المرتجعات'],
        ],
        'customer-rma-index' => [
            'heading' => 'المرتجعات',
        ],
        'view-customer-rma' => [
            'rma' => 'المرتجعات',
        ],
        'view-guest-rma' => [
            'rma' => 'المرتجعات',
        ],
    ],
];
