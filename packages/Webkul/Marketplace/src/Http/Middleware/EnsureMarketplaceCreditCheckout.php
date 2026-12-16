<?php

namespace Webkul\Marketplace\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Webkul\Checkout\Facades\Cart;
use Webkul\Marketplace\DataTypes\EgpAmount;
use Webkul\Marketplace\Exceptions\MarketplaceCreditException;
use Webkul\Marketplace\Services\MarketplaceCreditArrangementService;
use Webkul\Marketplace\Services\MarketplaceCreditValidationService;

/**
 * Pre-flight for placing a PayByCredit order on Bagisto's own
 * `shop.checkout.onepage.orders.store` route. Returns a clear 422 message
 * instead of letting the order transaction fail. It only acts when the cart's
 * payment method is `paybycredit`; every other method (Paymob included)
 * passes straight through.
 *
 * This is a friendly early check, not the authority: the same rules are
 * enforced again inside the order transaction (with the credit row locked)
 * by the payment-plan and credit-charge listeners.
 */
class EnsureMarketplaceCreditCheckout
{
    public function __construct(
        protected MarketplaceCreditArrangementService $arrangementService,
        protected MarketplaceCreditValidationService $creditValidationService,
    ) {}

    public function handle(Request $request, Closure $next)
    {
        if ($request->route()?->getName() !== 'shop.checkout.onepage.orders.store') {
            return $next($request);
        }

        $cart = Cart::getCart();

        if (! $cart || $cart->payment?->method !== 'paybycredit') {
            return $next($request);
        }

        try {
            $company = $this->arrangementService->checkoutCompany($cart);

            $selection = $this->arrangementService->selectionForCart($cart->id);

            if (! $selection) {
                throw new MarketplaceCreditException(trans('marketplace::app.shop.checkout.credit-arrangement.choose'));
            }

            $this->arrangementService->validate($company, $selection['arrangement'] ?? null, $selection['term_days'] ?? null, $selection['installments'] ?? null);

            DB::transaction(fn () => $this->creditValidationService->assertProjectedExposureWithinLimit(
                $company,
                EgpAmount::toMinorUnits((string) $cart->base_grand_total),
            ));
        } catch (MarketplaceCreditException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $next($request);
    }
}
