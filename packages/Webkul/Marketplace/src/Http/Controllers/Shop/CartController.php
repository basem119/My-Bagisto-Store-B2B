<?php

namespace Webkul\Marketplace\Http\Controllers\Shop;

use Webkul\Marketplace\Exceptions\VendorOfferValidationException;
use Webkul\Marketplace\Http\Requests\AddVendorOfferToCartRequest;
use Webkul\Marketplace\Services\MarketplaceCartService;
use Webkul\Shop\Http\Controllers\Controller;

/**
 * Marketplace add-to-cart form target. Holds no cart logic: validation is
 * in MarketplaceCartService and persistence in Bagisto's Cart.
 */
class CartController extends Controller
{
    public function __construct(
        protected MarketplaceCartService $cartService,
    ) {}

    public function store(AddVendorOfferToCartRequest $request)
    {
        try {
            $this->cartService->addToCart(
                (int) $request->validated('product_id'),
                (int) $request->validated('quantity'),
                $request->only(['selected_configurable_option', 'super_attribute']),
                $request->filled('vendor_product_id') ? (int) $request->validated('vendor_product_id') : null,
            );
        } catch (VendorOfferValidationException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('shop.checkout.cart.index')->with('success', trans('shop::app.checkout.cart.item-add-to-cart'));
    }
}
