<?php

/**
 * BagHub Arabic overrides for the Bagisto B2B Suite (`b2b::app.*`, installed in vendor/).
 *
 * Laravel merges this file over vendor/bagisto/b2b-suite/src/Resources/lang/ar/app.php,
 * so the package stays untouched and these keys survive a `composer install`.
 */
return [
    'admin' => [
        'acl' => [
            'b2b' => 'حلول الشركات (B2B)',
        ],
        'layouts' => [
            'b2b' => 'حلول الشركات (B2B)',
        ],
        'configuration' => [
            'index' => [
                'b2b' => [
                    'title' => 'حلول الشركات (B2B)',
                ],
            ],
        ],
        'quotes' => [
            'index' => [
                'mass-delete-success' => 'تم حذف عروض الأسعار المحددة بنجاح.',
            ],
        ],
    ],

    'shop' => [
        'customers' => [
            'account' => [
                'roles' => [
                    'being-used' => 'هذا الدور مُسند بالفعل لمستخدم في الشركة.',
                ],
            ],
        ],
    ],
];
