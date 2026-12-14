<?php

namespace Webkul\Marketplace\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\Marketplace\Exceptions\ProductOwnershipException;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Services\ProductOwnershipService;
use Webkul\Marketplace\Services\VendorOperatorService;

/**
 * Backend ownership boundary for Bagisto's own admin product console.
 *
 * Bagisto's product CRUD (controllers, ProductForm validation, views, Vue
 * components, media upload, configurable variant builder) is reused
 * unchanged. This middleware runs on every web request and only acts on
 * admin routes:
 *
 *  - Platform administrators: unchanged, except that a configurable update
 *    may only touch that product's own variants.
 *  - Vendor operators (admin accounts linked to a vendor): limited to an
 *    explicit route allow-list, and every product id they send — route
 *    parameter, mass-action indices, variant keys, related/up-sell/cross-sell
 *    ids — must belong to their vendor. Product search results are filtered
 *    to their own products. Bouncer's ACL still applies on top of this.
 */
class ScopeVendorOperatorProductConsole
{
    /**
     * Routes a vendor operator may reach (exact names or `prefix.*`).
     */
    protected const OPERATOR_ROUTES = [
        'admin.session.*',
        'admin.forget_password.*',
        'admin.reset_password.*',
        'admin.two_factor.*',
        'admin.account.edit',
        'admin.account.update',
        'admin.help.index',
        'admin.tinymce.upload',
        'admin.datagrid.saved_filters.*',
        'admin.catalog.products.index',
        'admin.catalog.products.store',
        'admin.catalog.products.copy',
        'admin.catalog.products.edit',
        'admin.catalog.products.update',
        'admin.catalog.products.delete',
        'admin.catalog.products.update_inventories',
        'admin.catalog.products.upload_link',
        'admin.catalog.products.upload_sample',
        'admin.catalog.products.mass_update',
        'admin.catalog.products.mass_delete',
        'admin.catalog.products.search',
        'admin.catalog.products.file.download',
        'admin.catalog.products.simple.customizable-options',
        'admin.catalog.products.virtual.customizable-options',
        'admin.catalog.products.configurable.options',
        'admin.catalog.products.downloadable.options',
        'admin.catalog.categories.tree',
        'admin.catalog.categories.search',
        'admin.catalog.attributes.options',
        'marketplace.admin.products.ownership.update',
    ];

    /**
     * Routes carrying a product id in the `{id}` parameter.
     */
    protected const PRODUCT_ID_ROUTES = [
        'admin.catalog.products.copy',
        'admin.catalog.products.edit',
        'admin.catalog.products.update',
        'admin.catalog.products.delete',
        'admin.catalog.products.update_inventories',
        'admin.catalog.products.upload_link',
        'admin.catalog.products.upload_sample',
        'admin.catalog.products.file.download',
        'admin.catalog.products.simple.customizable-options',
        'admin.catalog.products.virtual.customizable-options',
        'admin.catalog.products.configurable.options',
        'admin.catalog.products.downloadable.options',
        'marketplace.admin.products.ownership.update',
    ];

    public function __construct(
        protected ProductOwnershipService $ownershipService,
    ) {}

    public function handle(Request $request, Closure $next)
    {
        $routeName = $request->route()?->getName() ?? '';

        if (! str_starts_with($routeName, 'admin.') && ! str_starts_with($routeName, 'marketplace.admin.')) {
            return $next($request);
        }

        $admin = auth()->guard('admin')->user();

        if (! $admin) {
            return $next($request);
        }

        $vendor = $this->ownershipService->operatorVendorFor($admin);

        try {
            if (! $vendor) {
                // An unlinked account holding the vendor role must not fall back to the whole catalog.
                if ($admin->role?->name === VendorOperatorService::ROLE_NAME && ! $this->isAuthRoute($routeName)) {
                    abort(403, 'This vendor account is not linked to a vendor.');
                }

                if ($routeName === 'admin.catalog.products.update') {
                    $this->ownershipService->assertVariantsBelongToParent((int) $request->route('id'), array_keys((array) $request->input('variants', [])));
                }

                if ($routeName === 'admin.catalog.products.store' && ($error = $this->validateRequestedOwner($request))) {
                    return new JsonResponse([
                        'message' => $error,
                        'errors' => ['marketplace_owner_vendor_id' => [$error]],
                    ], 422);
                }

                return $next($request);
            }

            return $this->handleOperator($request, $next, $vendor, $routeName);
        } catch (ProductOwnershipException $e) {
            if ($request->expectsJson()) {
                return new JsonResponse(['message' => $e->getMessage()], 403);
            }

            abort(403, $e->getMessage());
        }
    }

    protected function handleOperator(Request $request, Closure $next, Vendor $vendor, string $routeName)
    {
        if ($this->isAuthRoute($routeName)) {
            return $next($request);
        }

        if (! $vendor->canManageProducts()) {
            abort(403, 'Your vendor account cannot manage products in its current status.');
        }

        $this->restrictConsoleChrome();

        if ($routeName === 'admin.dashboard.index') {
            return redirect()->route('admin.catalog.products.index');
        }

        if (! $this->routeAllowed($routeName)) {
            abort(403, 'Vendor accounts can only manage their own products.');
        }

        if (in_array($routeName, self::PRODUCT_ID_ROUTES, true)) {
            $this->assertOwned((int) $request->route('id'), $vendor);
        }

        if (in_array($routeName, ['admin.catalog.products.mass_update', 'admin.catalog.products.mass_delete'], true)) {
            foreach ((array) $request->input('indices', []) as $productId) {
                $this->assertOwned((int) $productId, $vendor);
            }
        }

        if ($routeName === 'admin.catalog.products.store' && $request->filled('type')
            && ! in_array($request->input('type'), ProductOwnershipService::SUPPORTED_REGULAR_VENDOR_TYPES, true)) {
            throw new ProductOwnershipException('Vendor accounts can create simple, configurable, virtual and downloadable products only.');
        }

        if ($routeName === 'admin.catalog.products.update') {
            $productId = (int) $request->route('id');

            $this->ownershipService->assertVariantsBelongToParent($productId, array_keys((array) $request->input('variants', [])));

            foreach (['related_products', 'up_sells', 'cross_sells'] as $field) {
                foreach ((array) $request->input($field, []) as $linkedId) {
                    $this->assertOwned((int) $linkedId, $vendor);
                }
            }
        }

        $response = $next($request);

        if ($routeName === 'admin.catalog.products.search') {
            return $this->filterSearchResults($response, $vendor);
        }

        return $response;
    }

    /**
     * Validates the owner picked in the create dialog before Bagisto creates
     * the product, so an invalid choice never leaves an unowned product behind.
     */
    protected function validateRequestedOwner(Request $request): ?string
    {
        $requestedId = $request->input('marketplace_owner_vendor_id');

        if (! $requestedId) {
            return null;
        }

        if (! bouncer()->hasPermission('marketplace.vendor_products.update')) {
            return 'You are not allowed to assign product ownership.';
        }

        $vendor = Vendor::query()->find($requestedId);

        if (! $vendor || $vendor->status === \Webkul\Marketplace\Enums\VendorStatus::REJECTED) {
            return 'The selected owner is not available.';
        }

        if (! $vendor->isSystem() && $request->filled('type')
            && ! in_array($request->input('type'), ProductOwnershipService::SUPPORTED_REGULAR_VENDOR_TYPES, true)) {
            return 'Only the Platform can own '.$request->input('type').' products.';
        }

        return null;
    }

    protected function assertOwned(int $productId, Vendor $vendor): void
    {
        if (! $productId || ! $this->ownershipService->isOwnedBy($productId, $vendor)) {
            throw new ProductOwnershipException('This product does not belong to your vendor.');
        }
    }

    protected function routeAllowed(string $routeName): bool
    {
        foreach (self::OPERATOR_ROUTES as $allowed) {
            if ($allowed === $routeName || (str_ends_with($allowed, '.*') && str_starts_with($routeName, substr($allowed, 0, -1)))) {
                return true;
            }
        }

        return false;
    }

    protected function isAuthRoute(string $routeName): bool
    {
        foreach (['admin.session.', 'admin.forget_password.', 'admin.reset_password.', 'admin.two_factor.'] as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Request-scoped config only: hides sidebar entries the operator cannot
     * use and the product types it cannot create. Nothing is persisted.
     */
    protected function restrictConsoleChrome(): void
    {
        config(['product_types' => array_intersect_key(
            config('product_types', []),
            array_flip(ProductOwnershipService::SUPPORTED_REGULAR_VENDOR_TYPES)
        )]);

        config(['menu.admin' => array_values(array_filter(
            config('menu.admin', []),
            fn ($item) => in_array($item['key'] ?? '', ['catalog', 'catalog.products'], true)
        ))]);
    }

    protected function filterSearchResults($response, Vendor $vendor)
    {
        if (! $response instanceof JsonResponse) {
            return $response;
        }

        $payload = $response->getData(true);

        if (! isset($payload['data']) || ! is_array($payload['data'])) {
            return $response;
        }

        $payload['data'] = array_values(array_filter(
            $payload['data'],
            fn ($item) => isset($item['id']) && $this->ownershipService->isOwnedBy((int) $item['id'], $vendor)
        ));

        return $response->setData($payload);
    }
}
