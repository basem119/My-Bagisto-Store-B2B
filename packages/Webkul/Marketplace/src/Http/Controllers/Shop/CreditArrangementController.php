<?php

namespace Webkul\Marketplace\Http\Controllers\Shop;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\Checkout\Facades\Cart;
use Webkul\Marketplace\Exceptions\MarketplaceCreditException;
use Webkul\Marketplace\Services\MarketplaceCreditArrangementService;
use Webkul\Shop\Http\Controllers\Controller;

/**
 * Storefront endpoints behind the PayByCredit "Full Payment / Payment Terms"
 * panel on Bagisto's own checkout page. The options shown are derived from
 * the company's live payment policy; the stored choice is validated here and
 * again when the order is placed.
 */
class CreditArrangementController extends Controller
{
    public function __construct(
        protected MarketplaceCreditArrangementService $arrangementService,
    ) {}

    /**
     * The policy-approved options for the current cart and any stored choice.
     */
    public function show(): JsonResponse
    {
        $cart = Cart::getCart();

        try {
            $company = $this->arrangementService->checkoutCompany($cart);

            $options = $this->arrangementService->optionsFor($company);
        } catch (MarketplaceCreditException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $selection = null;

        if ($stored = $this->arrangementService->selectionForCart($cart->id)) {
            try {
                $selection = $this->arrangementService->validate($company, $stored['arrangement'] ?? null, $stored['term_days'] ?? null, $stored['installments'] ?? null);
            } catch (MarketplaceCreditException) {
                $selection = null;
            }
        }

        return response()->json([
            'options'   => $options,
            'selection' => $selection,
        ]);
    }

    /**
     * Validate and store the customer's choice for the current cart.
     */
    public function store(Request $request): JsonResponse
    {
        $cart = Cart::getCart();

        try {
            $company = $this->arrangementService->checkoutCompany($cart);

            $selection = $this->arrangementService->validate(
                $company,
                $request->input('arrangement'),
                $request->input('term_days'),
                $request->input('installments'),
            );
        } catch (MarketplaceCreditException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->arrangementService->remember($cart->id, $selection);

        return response()->json(['selection' => $selection]);
    }
}
