<?php

namespace Webkul\Marketplace\Listeners;

use Webkul\Marketplace\Services\ProductOwnershipService;

/**
 * `catalog.product.update.after` — variants added in Bagisto's configurable
 * variant editor are created by the core Configurable type without any
 * Marketplace involvement; they inherit their parent's owner and listing
 * status here, so a configurable family never has mixed owners.
 */
class SyncProductFamilyOwnership
{
    public function __construct(
        protected ProductOwnershipService $ownershipService,
    ) {}

    public function handle($product): void
    {
        if (! $product || ! isset($product->id)) {
            return;
        }

        $this->ownershipService->syncFamily((int) $product->id);
    }
}
