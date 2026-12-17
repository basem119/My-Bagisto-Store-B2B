<?php

use Illuminate\Support\Facades\Route;
use Webkul\Marketplace\Http\Controllers\Shop\BrandController;
use Webkul\Marketplace\Http\Controllers\Shop\CartController;
use Webkul\Marketplace\Http\Controllers\Shop\CreditArrangementController;
use Webkul\Marketplace\Http\Controllers\Shop\MarketplaceController;

/**
 * Public marketplace product discovery — no `customer` middleware (mirrors
 * Bagisto's own public product/category browsing). Distinct from `/vendor`
 * (vendor portal, Phase 6/7) and `/admin/marketplace` (admin oversight).
 */
Route::prefix('marketplace')->middleware(['web', 'theme', 'locale', 'currency'])->group(function () {
    Route::get('', [MarketplaceController::class, 'index'])->name('marketplace.shop.index');

    Route::get('products/{urlKey}', [MarketplaceController::class, 'show'])->name('marketplace.shop.products.show');

    /**
     * No `customer` middleware here either — mirrors Bagisto's own generic
     * `/cart/add`, which allows guest carts. Guard is inside the service
     * (vendor/offer/quantity validation), not the route.
     */
    Route::post('cart/add', [CartController::class, 'store'])->name('marketplace.shop.cart.add');

    // BagHub web app manifest (app icons), linked from shop/brand/head.blade.php.
    Route::get('manifest.webmanifest', [BrandController::class, 'manifest'])->name('marketplace.shop.manifest');
});


/**
 * PayByCredit payment arrangement (Full Payment / Payment Terms) for the
 * current checkout cart. Customer-only; options and validation come from the
 * company's Marketplace payment policy, never from the request.
 */
Route::prefix('marketplace/checkout/credit-arrangement')
    ->middleware(['web', 'theme', 'locale', 'currency', 'customer'])
    ->controller(CreditArrangementController::class)
    ->group(function () {
        Route::get('', 'show')->name('marketplace.shop.checkout.credit-arrangement.show');

        Route::post('', 'store')->name('marketplace.shop.checkout.credit-arrangement.store');
    });
