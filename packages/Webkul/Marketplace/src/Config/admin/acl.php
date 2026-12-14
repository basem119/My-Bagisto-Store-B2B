<?php

return [
    [
        'key' => 'marketplace',
        'name' => 'marketplace::app.admin.acl.marketplace',
        'route' => 'marketplace.admin.vendors.index',
        'sort' => 1,
    ], [
        'key' => 'marketplace.vendors',
        'name' => 'marketplace::app.admin.acl.vendors',
        'route' => 'marketplace.admin.vendors.index',
        'sort' => 1,
    ], [
        'key' => 'marketplace.vendors.view',
        'name' => 'marketplace::app.admin.acl.view',
        'route' => 'marketplace.admin.vendors.view',
        'sort' => 1,
    ], [
        'key' => 'marketplace.vendors.commission',
        'name' => 'marketplace::app.admin.acl.commission',
        'route' => 'marketplace.admin.vendors.commission',
        'sort' => 2,
    ], [
        'key' => 'marketplace.vendors.approve',
        'name' => 'marketplace::app.admin.acl.approve',
        'route' => 'marketplace.admin.vendors.approve',
        'sort' => 2,
    ], [
        'key' => 'marketplace.vendors.reject',
        'name' => 'marketplace::app.admin.acl.reject',
        'route' => 'marketplace.admin.vendors.reject',
        'sort' => 3,
    ], [
        'key' => 'marketplace.vendors.suspend',
        'name' => 'marketplace::app.admin.acl.suspend',
        'route' => 'marketplace.admin.vendors.suspend',
        'sort' => 4,
    ], [
        'key' => 'marketplace.vendors.reactivate',
        'name' => 'marketplace::app.admin.acl.reactivate',
        'route' => 'marketplace.admin.vendors.reactivate',
        'sort' => 5,
    ], [
        'key' => 'marketplace.vendor_products',
        'name' => 'marketplace::app.admin.acl.vendor-products',
        'route' => 'marketplace.admin.vendor-products.index',
        'sort' => 6,
    ], [
        // Change a product's owner (platform admins) or listing status (vendor operators: own products only).
        'key' => 'marketplace.vendor_products.update',
        'name' => 'marketplace::app.admin.acl.product-ownership',
        'route' => 'marketplace.admin.products.ownership.update',
        'sort' => 1,
    ], [
        'key' => 'marketplace.vendors.operators',
        'name' => 'marketplace::app.admin.acl.operators',
        'route' => [
            'marketplace.admin.vendors.operators.store',
            'marketplace.admin.vendors.operators.destroy',
        ],
        'sort' => 6,
    ], [
        'key' => 'marketplace.vendor_orders',
        'name' => 'marketplace::app.admin.acl.vendor-orders',
        'route' => 'marketplace.admin.vendor-orders.index',
        'sort' => 7,
    ],
];
