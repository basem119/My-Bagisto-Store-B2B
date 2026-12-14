<?php

namespace Webkul\Marketplace\Listeners;

use Webkul\Marketplace\Services\ProductOwnershipService;

/**
 * `checkout.cart.add.before` (payload: product id) — runs for every cart
 * add, whether it comes from Bagisto's own product page or from the
 * Marketplace endpoint. Products of an inactive/suspended vendor, or not
 * listed by their vendor, are rejected; Bagisto's cart controllers turn the
 * exception into their normal error message.
 */
class GuardMarketplaceCartAdd
{
    public function __construct(
        protected ProductOwnershipService $ownershipService,
    ) {}

    public function handle($productId): void
    {
        if ($productId) {
            $this->ownershipService->assertPurchasable((int) $productId);
        }
    }
}
