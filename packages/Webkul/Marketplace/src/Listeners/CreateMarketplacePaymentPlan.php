<?php

namespace Webkul\Marketplace\Listeners;

use Webkul\Marketplace\Models\PaymentPlan;
use Webkul\Marketplace\Services\MarketplaceCompanyResolver;
use Webkul\Marketplace\Services\MarketplaceCreditArrangementService;
use Webkul\Marketplace\Services\MarketplacePaymentPlanService;
use Webkul\Sales\Contracts\Order as OrderContract;

/**
 * Creates the Phase 12C payment plan for credit-funded ("paybycredit")
 * orders, immediately after Phase 12B's financialization listener runs for
 * the same 'checkout.order.save.after' event (registered after it in
 * MarketplaceServiceProvider::boot()). No-op for any order not paid by
 * company credit.
 *
 * The customer's checkout choice (Full Payment / Payment Terms) is read from
 * the server-side selection for the order's cart and re-validated against
 * the company's live policy here, inside the order transaction. With no
 * stored choice (e.g. an order not placed through the storefront checkout)
 * it falls back to Full Payment, which is the previous behaviour.
 */
class CreateMarketplacePaymentPlan
{
    public function __construct(
        protected MarketplaceCompanyResolver $companyResolver,
        protected MarketplacePaymentPlanService $paymentPlanService,
        protected MarketplaceCreditArrangementService $arrangementService,
    ) {}

    public function handle(OrderContract $order): void
    {
        if ($order->payment?->method !== 'paybycredit') {
            return;
        }

        $company = $this->companyResolver->resolve($order->customer, $order->cart?->company_id);

        /**
         * A repeated event for an order that already has its plan: let the
         * plan service's idempotent path verify company/amount and return the
         * historical snapshot, without re-deriving terms from a policy that
         * may have changed since.
         */
        if (PaymentPlan::query()->where('order_id', $order->id)->exists()) {
            $this->paymentPlanService->createForOrder($order, $company);

            return;
        }

        $selection = $this->arrangementService->selectionForCart($order->cart_id);

        $arrangement = $this->arrangementService->validate(
            $company,
            $selection['arrangement'] ?? MarketplaceCreditArrangementService::FULL_PAYMENT,
            $selection['term_days'] ?? null,
            $selection['installments'] ?? null,
        );

        $this->paymentPlanService->createForOrder(
            $order,
            $company,
            $arrangement['term_days'],
            $arrangement['installments'],
        );
    }
}
