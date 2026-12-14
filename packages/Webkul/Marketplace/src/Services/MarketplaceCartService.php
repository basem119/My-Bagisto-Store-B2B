<?php

namespace Webkul\Marketplace\Services;

use Webkul\Checkout\Facades\Cart;
use Webkul\Marketplace\Exceptions\VendorOfferValidationException;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Marketplace add-to-cart entry point. Validates that the product is a
 * listed Marketplace product of an eligible owner, then hands the request to
 * Bagisto's own `Cart::addProduct()` unchanged — Bagisto computes the price
 * (base/customer-group/catalog-rule), checks Bagisto inventory and, for a
 * configurable, validates the selected variant. The ownership snapshot is
 * attached by SyncMarketplaceCartSnapshot for every cart path.
 */
class MarketplaceCartService
{
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductOwnershipService $ownershipService,
    ) {}

    /**
     * @return \Webkul\Checkout\Contracts\Cart
     */
    public function addToCart(int $productId, int $quantity, array $options = [], ?int $legacyVendorProductId = null)
    {
        if ($quantity < 1) {
            throw new VendorOfferValidationException('Quantity must be at least 1.');
        }

        $product = $this->productRepository->find($productId);

        if (! $product || $product->parent_id) {
            throw new VendorOfferValidationException('This product is not available in the marketplace.');
        }

        $ownership = $this->ownershipService->sellableOwnership($product->id);

        if (! $ownership) {
            throw new VendorOfferValidationException('This product is not currently available in the marketplace.');
        }

        // Old forms posted an offer id; accept it only if it is this product's ownership record.
        if ($legacyVendorProductId !== null && $legacyVendorProductId !== (int) $ownership->id) {
            throw new VendorOfferValidationException('This vendor offer does not belong to the requested product.');
        }

        try {
            $cart = Cart::addProduct($product, array_merge(
                array_intersect_key($options, array_flip(['selected_configurable_option', 'super_attribute'])),
                [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                ]
            ));
        } catch (VendorOfferValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new VendorOfferValidationException($e->getMessage(), 0, $e);
        }

        return $cart;
    }
}
