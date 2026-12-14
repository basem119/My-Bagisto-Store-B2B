<?php

namespace Webkul\Marketplace\Listeners;

use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Marketplace\Services\ProductOwnershipService;

/**
 * `checkout.cart.collect.totals.before` — keeps each top-level cart item's
 * `additional.marketplace` snapshot in step with the product's current
 * owner. Bagisto copies `additional` onto the order item at checkout, so the
 * order keeps the owner (vendor id/name/type) and price that applied at
 * purchase time, even if ownership changes later.
 *
 * Type-agnostic: works for simple and configurable items alike (for a
 * configurable the parent line carries the snapshot). Prices are never
 * touched here: Bagisto's own price calculation stays authoritative.
 */
class SyncMarketplaceCartSnapshot
{
    public function __construct(
        protected ProductOwnershipService $ownershipService,
    ) {}

    public function handle(CartContract $cart): void
    {
        foreach ($cart->items as $item) {
            if ($item->parent_id) {
                continue;
            }

            $additional = $item->additional ?? [];
            $ownership = $this->ownershipService->sellableOwnership((int) $item->product_id);

            $expected = $ownership
                ? $this->ownershipService->snapshot($ownership, $item->base_price)
                : null;

            if (($additional['marketplace'] ?? null) == $expected) {
                continue;
            }

            if ($expected === null) {
                unset($additional['marketplace']);
            } else {
                $additional['marketplace'] = $expected;
            }

            $item->additional = $additional;
            $item->save();
        }
    }
}
