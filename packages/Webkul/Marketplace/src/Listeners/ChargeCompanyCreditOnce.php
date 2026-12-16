<?php

namespace Webkul\Marketplace\Listeners;

use Illuminate\Support\Facades\DB;
use Webkul\B2BSuite\Helpers\CreditManager;
use Webkul\B2BSuite\Listeners\Order as B2BOrderListener;
use Webkul\B2BSuite\Models\CompanyCreditTransaction;
use Webkul\B2BSuite\Repositories\CompanyCreditRepository;
use Webkul\B2BSuite\Repositories\CustomerQuoteRepository;
use Webkul\Marketplace\Services\MarketplaceCompanyResolver;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * B2B Suite's order listener with its "Pay By Credit" charge made
 * idempotent and unambiguous. Bound over the B2B listener in the container;
 * every other behaviour (quotes, cancellation revert, invoice/shipment
 * updates) is inherited unchanged.
 *
 * - The company is resolved strictly (exactly one membership), never via
 *   `companies->first()`.
 * - The credit row is locked and an existing PURCHASED ledger entry for the
 *   same order short-circuits the charge, so a repeated
 *   `checkout.order.save.after` cannot charge the company twice.
 * - The charge itself is still B2B's own CreditManager::purchase(), inside
 *   the order transaction, so a failed order rolls it back.
 */
class ChargeCompanyCreditOnce extends B2BOrderListener
{
    public function __construct(
        CustomerQuoteRepository $customerQuoteRepository,
        OrderRepository $orderRepository,
        CreditManager $creditManager,
        protected CompanyCreditRepository $companyCreditRepository,
        protected MarketplaceCompanyResolver $companyResolver,
    ) {
        parent::__construct($customerQuoteRepository, $orderRepository, $creditManager);
    }

    /**
     * Charge a "Pay By Credit" order to the buyer's company credit exactly once.
     */
    public function chargeCompanyCredit(OrderContract $order): void
    {
        if ($order->payment?->method !== 'paybycredit') {
            return;
        }

        if (! $this->creditManager->isActive()) {
            return;
        }

        $company = $this->companyResolver->resolve($order->customer, $order->cart?->company_id);

        if (! $credit = $this->creditManager->find($company->id)) {
            return;
        }

        DB::transaction(function () use ($credit, $order) {
            $locked = $this->companyCreditRepository->findForUpdate($credit->id);

            $alreadyCharged = CompanyCreditTransaction::query()
                ->where('company_credit_id', $locked->id)
                ->where('operation', CompanyCreditTransaction::OPERATION_PURCHASED)
                ->where('order_id', $order->id)
                ->exists();

            if ($alreadyCharged) {
                return;
            }

            $this->creditManager->purchase($locked, (float) $order->base_grand_total, $order->id, [
                'type' => 'customer',
                'id'   => $order->customer_id,
            ]);
        });
    }
}
