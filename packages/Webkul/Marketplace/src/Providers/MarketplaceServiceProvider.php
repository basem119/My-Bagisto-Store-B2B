<?php

namespace Webkul\Marketplace\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\Core;
use Webkul\Marketplace\Console\Commands\AuditProductOwnership;
use Webkul\Marketplace\Console\Commands\SetupLocalization;
use Webkul\Marketplace\Support\LocaleBasedConfigFields;
use Webkul\Marketplace\Support\LocalizedCore;
use Webkul\B2BSuite\Listeners\Order as B2BOrderListener;
use Webkul\B2BSuite\Payment\PayByCredit;
use Webkul\Marketplace\Http\Middleware\EnsureMarketplaceCreditCheckout;
use Webkul\Marketplace\Http\Middleware\EnsureVendorContext;
use Webkul\Marketplace\Http\Middleware\ScopeVendorOperatorProductConsole;
use Webkul\Marketplace\Http\Middleware\SetAdminLocale;
use Webkul\Marketplace\Listeners\AllocateCompanyFeeToInvoice;
use Webkul\Marketplace\Listeners\ApplyCompanyPlatformFeeToCart;
use Webkul\Marketplace\Listeners\AssignProductOwnershipOnCreate;
use Webkul\Marketplace\Listeners\ChargeCompanyCreditOnce;
use Webkul\Marketplace\Listeners\CreateMarketplacePaymentPlan;
use Webkul\Marketplace\Listeners\FinancializeMarketplaceOrder;
use Webkul\Marketplace\Listeners\GuardMarketplaceCartAdd;
use Webkul\Marketplace\Listeners\ScopeProductDataGrid;
use Webkul\Marketplace\Listeners\SyncMarketplaceCartSnapshot;
use Webkul\Marketplace\Listeners\SyncProductFamilyOwnership;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Payment\MarketplacePayByCredit;
use Webkul\Marketplace\Policies\VendorPolicy;
use Webkul\Marketplace\Services\ProductOwnershipService;
use Webkul\Marketplace\Type\MarketplaceAwareConfigurable;
use Webkul\Marketplace\Type\MarketplaceAwareDownloadable;
use Webkul\Marketplace\Type\MarketplaceAwareSimple;
use Webkul\Marketplace\Type\MarketplaceAwareVirtual;
use Webkul\Product\Type\Configurable;
use Webkul\Product\Type\Downloadable;
use Webkul\Product\Type\Simple;
use Webkul\Product\Type\Virtual;

/**
 * Registers the vendor-scoped authorization boundary, routes, views and ACL.
 * Kept separate from ModuleServiceProvider (which Concord uses purely for
 * migrations/models), same pattern as Paymob's ModuleServiceProvider ->
 * PaymobServiceProvider split. Routes are loaded manually here (not via
 * Concord's route auto-loading) for consistency with B2BSuiteServiceProvider's
 * own manual `Route::middleware('web')->group(...)` precedent.
 */
class MarketplaceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/admin/acl.php', 'acl');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/system.php', 'core');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/localization.php', 'marketplace.localization');

        $this->app->singleton(ProductOwnershipService::class);

        /**
         * `core()` with locale-aware money formatting (Arabic: 1,980.50 ج.م).
         * Only formatCurrency() differs from Bagisto's Core.
         */
        $this->app->singleton(Core::class, LocalizedCore::class);

        /**
         * Per-language storefront texts (header offer...), see
         * marketplace.localization.locale_based_config_fields. Applied once
         * every provider is registered (Admin defines these fields) and
         * before any boots, because Bagisto's SystemConfig keeps the first
         * config('core') it reads, which can happen while providers boot.
         */
        $this->app->booting(function () {
            LocaleBasedConfigFields::apply(config('marketplace.localization.locale_based_config_fields', []));
        });

        /**
         * Same container-rebinding pattern B2B Suite itself uses — the core
         * product types are never edited. The subclasses only add the
         * ownership check to Bagisto's cart-item validation; pricing and
         * inventory stay Bagisto's (see EnforcesMarketplaceOwnership).
         */
        $this->app->bind(Simple::class, MarketplaceAwareSimple::class);
        $this->app->bind(Configurable::class, MarketplaceAwareConfigurable::class);
        $this->app->bind(Virtual::class, MarketplaceAwareVirtual::class);
        $this->app->bind(Downloadable::class, MarketplaceAwareDownloadable::class);

        /**
         * PayByCredit keeps its B2B code and class key; the subclass only adds
         * the Marketplace eligibility rules (single company, EGP, active
         * payment policy). The B2B order listener is rebound so its credit
         * charge is idempotent per order. Paymob and every other method are
         * untouched.
         */
        $this->app->bind(PayByCredit::class, MarketplacePayByCredit::class);
        $this->app->bind(B2BOrderListener::class, ChargeCompanyCreditOnce::class);
    }

    public function boot(): void
    {
        Gate::policy(Vendor::class, VendorPolicy::class);

        $this->app['router']->aliasMiddleware('vendor.context', EnsureVendorContext::class);

        /**
         * Ownership boundary for Bagisto's admin product console. Appended to
         * the `web` group so it covers Bagisto's own admin routes without
         * editing them; it is a no-op outside admin routes. Registered on the
         * HTTP kernel (not only the router), because the kernel re-syncs its
         * own middleware groups onto the router when it handles a request.
         */
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
            ->appendMiddlewareToGroup('web', ScopeVendorOperatorProductConsole::class);

        /**
         * Admin panel language: channel default (Arabic) or ?admin_locale=.
         */
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
            ->appendMiddlewareToGroup('web', SetAdminLocale::class);

        Route::middleware('web')->group(dirname(__DIR__).'/Routes/web.php');

        /**
         * PayByCredit place-order pre-flight. Pushed after every provider has
         * booted, because Shop (booted after this module) defines the `shop`
         * group and would otherwise overwrite it. No-op for any other route
         * or payment method.
         */
        $this->app->booted(function () {
            Route::pushMiddlewareToGroup('shop', EnsureMarketplaceCreditCheckout::class);
        });

        $this->loadViewsFrom(dirname(__DIR__).'/Resources/views', 'marketplace');

        // <x-marketplace::vendor.layout> and friends resolve to Resources/views/components/*.
        Blade::anonymousComponentNamespace('marketplace::components', 'marketplace');

        $this->loadTranslationsFrom(dirname(__DIR__).'/Resources/lang', 'marketplace');

        if ($this->app->runningInConsole()) {
            $this->commands([AuditProductOwnership::class, SetupLocalization::class]);
        }

        /**
         * Arabic font in the admin for right-to-left locales.
         */
        Event::listen('bagisto.admin.layout.head.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::admin.layouts.arabic-font');
        });

        Event::listen('bagisto.admin.layout.head', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::admin.layouts.arabic-font');
        });

        /**
         * Admin language switch (both the signed-in and the login layouts).
         */
        Event::listen('bagisto.admin.layout.body.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::admin.layouts.language-switch');
        });

        /**
         * Product ownership (Bagisto's admin product controller events).
         */
        Event::listen('catalog.product.create.after', AssignProductOwnershipOnCreate::class);
        Event::listen('catalog.product.update.after', SyncProductFamilyOwnership::class);
        Event::listen('datagrid.product_data_grid.columns.prepare.after', [ScopeProductDataGrid::class, 'addOwnerColumn']);
        Event::listen('datagrid.product_data_grid.query_builder.prepare.after', [ScopeProductDataGrid::class, 'scopeQuery']);

        /**
         * Cart / checkout.
         */
        Event::listen('checkout.cart.add.before', GuardMarketplaceCartAdd::class);
        Event::listen('checkout.cart.collect.totals.before', SyncMarketplaceCartSnapshot::class);
        Event::listen('checkout.cart.collect.totals.after', ApplyCompanyPlatformFeeToCart::class);
        Event::listen('checkout.order.save.after', FinancializeMarketplaceOrder::class);
        Event::listen('checkout.order.save.after', CreateMarketplacePaymentPlan::class);
        Event::listen('sales.invoice.save.after', AllocateCompanyFeeToInvoice::class);

        /**
         * Admin product console: ownership panel on the edit page and owner
         * picker in the create dialog (Bagisto's own view hooks).
         */
        Event::listen('bagisto.admin.catalog.product.edit.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::admin.catalog.products.ownership');
        });

        Event::listen('bagisto.admin.catalog.products.create_form.general.controls.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::admin.catalog.products.create-owner');
        });

        /**
         * Read-only marketplace panel on the existing admin order-item
         * display (Bagisto's own extension hook — no core Blade file is
         * touched). No-op for any order item without marketplace metadata.
         */
        Event::listen('bagisto.admin.sales.order.list.item.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::admin.order-items.marketplace-info');
        });

        /**
         * BagHub brand layer (C8): font + tokens in <head>, logo and brand
         * line in both headers, brand strip under the footer. Bagisto's own
         * hooks only; no core Shop file is edited.
         */
        Event::listen('bagisto.shop.layout.head.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::shop.brand.head');
        });

        Event::listen('bagisto.shop.components.layouts.header.desktop.bottom.logo.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::shop.brand.header-logo', ['variant' => 'desktop']);
        });

        Event::listen('bagisto.shop.components.layouts.header.mobile.logo.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::shop.brand.header-logo', ['variant' => 'mobile']);
        });

        Event::listen('bagisto.shop.layout.footer.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::shop.brand.footer');
        });

        /**
         * Home banners: phone image swap for the carousel slides that
         * BagHubStorefrontSeeder writes (Bagisto's carousel has no mobile image).
         */
        Event::listen('bagisto.shop.layout.vue-app-mount.before', function ($viewRenderEventManager) {
            if (request()->routeIs('shop.home.index')) {
                $viewRenderEventManager->addTemplate('marketplace::shop.brand.mobile-banner');
            }
        });

        Event::listen('bagisto.shop.checkout.cart.summary.grand_total.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::shop.checkout.company-fee');
        });

        Event::listen('bagisto.shop.checkout.onepage.summary.grand_total.before', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::shop.checkout.company-fee');
        });

        /**
         * PayByCredit Full Payment / Payment Terms panel, rendered by Bagisto's
         * own payment-step hook; it only shows when PayByCredit is selected.
         */
        Event::listen('bagisto.shop.checkout.onepage.payment_methods.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::shop.checkout.credit-arrangement');
        });

        /**
         * Read-only PayByCredit payment plan (term and installments) under the
         * payment method on the admin order page and the buyer's order page.
         * Renders nothing for orders without a plan.
         */
        Event::listen('bagisto.admin.sales.order.payment-method.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::payment-plan.summary');
        });

        Event::listen('bagisto.shop.customers.account.orders.view.payment_method_details.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('marketplace::payment-plan.summary');
        });
    }
}
