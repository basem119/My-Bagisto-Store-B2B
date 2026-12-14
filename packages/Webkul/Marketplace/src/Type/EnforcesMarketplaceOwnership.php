<?php

namespace Webkul\Marketplace\Type;

use Webkul\Checkout\Contracts\CartItem;
use Webkul\Marketplace\Services\ProductOwnershipService;
use Webkul\Product\DataTypes\CartItemValidationResult;

/**
 * Adds the Marketplace ownership check to Bagisto's own cart-item
 * validation, which runs on every cart read/update and again at the start
 * of checkout (`Cart::validateItems()`). A product whose regular vendor is
 * no longer active, or which its vendor unlisted, becomes an inactive item
 * and is removed by Bagisto exactly like a disabled product.
 *
 * Pricing is left entirely to the parent type: Bagisto's base price,
 * customer-group price, catalog rules and tax stay authoritative. (The old
 * implementation overwrote the price with a vendor offer price; that
 * override is gone.)
 */
trait EnforcesMarketplaceOwnership
{
    public function validateCartItem(CartItem $item): CartItemValidationResult
    {
        $validation = parent::validateCartItem($item);

        if ($validation->isItemInactive()) {
            return $validation;
        }

        if (! app(ProductOwnershipService::class)->isPurchasable((int) $item->product_id)) {
            $validation->itemIsInactive();
        }

        return $validation;
    }
}