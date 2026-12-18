<?php

return [
    [
        'key' => 'marketplace',
        'name' => 'marketplace::app.admin.system.marketplace.title',
        'info' => 'marketplace::app.admin.system.marketplace.info',
        'sort' => 90,
    ], [
        'key' => 'marketplace.financial',
        'name' => 'marketplace::app.admin.system.marketplace.financial.title',
        'info' => 'marketplace::app.admin.system.marketplace.financial.info',
        'icon' => 'settings/store.svg',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'company_fee_rate',
                'title' => 'marketplace::app.admin.system.marketplace.financial.company-fee-rate',
                'type' => 'text',
                'default' => '0',
                'channel_based' => false,
                'locale_based' => false,
                'validation' => 'required|numeric|min:0|max:100',
            ], [
                'name' => 'default_vendor_commission_rate',
                'title' => 'marketplace::app.admin.system.marketplace.financial.default-vendor-commission-rate',
                'type' => 'text',
                'default' => '0',
                'channel_based' => false,
                'locale_based' => false,
                'validation' => 'required|numeric|min:0|max:100',
            ],
        ],
    ], [
        'key' => 'marketplace.storefront',
        'name' => 'marketplace::app.admin.system.marketplace.storefront.title',
        'info' => 'marketplace::app.admin.system.marketplace.storefront.info',
        'icon' => 'settings/store.svg',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'whatsapp_number',
                'title' => 'marketplace::app.admin.system.marketplace.storefront.whatsapp-number',
                'info' => 'marketplace::app.admin.system.marketplace.storefront.whatsapp-number-info',
                'type' => 'text',
                'default' => '',
                'channel_based' => false,
                'locale_based' => false,
                'validation' => 'nullable|regex:/^\+?[0-9 ]{8,20}$/',
            ],
        ],
    ],
];