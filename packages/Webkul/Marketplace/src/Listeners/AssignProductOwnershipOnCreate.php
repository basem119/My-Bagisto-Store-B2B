<?php

namespace Webkul\Marketplace\Listeners;

use Webkul\Marketplace\Enums\VendorProductStatus;
use Webkul\Marketplace\Exceptions\ProductOwnershipException;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Services\ProductOwnershipService;

/**
 * `catalog.product.create.after` — fired by Bagisto's own admin
 * ProductController for "create" and "copy". Gives every product created in
 * the admin product console exactly one owner:
 *
 *  - vendor operator  -> always their own vendor (any submitted owner is ignored);
 *  - platform admin   -> the owner chosen in the create dialog when they hold
 *                        `marketplace.vendor_products.update`, otherwise the Platform;
 *  - copy             -> the source product's owner (operators: their own vendor).
 *
 * Products created outside the admin console (imports, seeders, API) are
 * left unowned and therefore outside the Marketplace catalog until an
 * administrator assigns them.
 */
class AssignProductOwnershipOnCreate
{
    public function __construct(
        protected ProductOwnershipService $ownershipService,
    ) {}

    public function handle($product): void
    {
        if (! $product || $product->parent_id) {
            return;
        }

        $request = request();
        $routeName = $request->route()?->getName();

        if (! in_array($routeName, ['admin.catalog.products.store', 'admin.catalog.products.copy'], true)) {
            return;
        }

        $admin = auth()->guard('admin')->user();

        if (! $admin) {
            return;
        }

        $owner = $this->ownershipService->operatorVendorFor($admin)
            ?? $this->platformAdminChoice($routeName, $request);

        $this->ownershipService->assign($product->id, $owner, VendorProductStatus::ACTIVE->value);
    }

    protected function platformAdminChoice(string $routeName, $request): Vendor
    {
        if ($routeName === 'admin.catalog.products.copy') {
            return $this->ownershipService->ownerOf((int) $request->route('id'))
                ?? $this->ownershipService->platformVendor();
        }

        $requestedId = $request->input('marketplace_owner_vendor_id');

        if (! $requestedId || ! bouncer()->hasPermission('marketplace.vendor_products.update')) {
            return $this->ownershipService->platformVendor();
        }

        $vendor = Vendor::query()->find($requestedId);

        if (! $vendor) {
            throw new ProductOwnershipException('The selected owner does not exist.');
        }

        return $vendor;
    }
}
