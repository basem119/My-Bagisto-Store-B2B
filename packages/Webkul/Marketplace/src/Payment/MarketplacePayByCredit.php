<?php

namespace Webkul\Marketplace\Payment;

use Throwable;
use Webkul\B2BSuite\Payment\PayByCredit;
use Webkul\Marketplace\Enums\FinancialCurrency;
use Webkul\Marketplace\Services\MarketplaceCompanyResolver;
use Webkul\Marketplace\Services\MarketplaceCreditArrangementService;

/**
 * B2B Suite's "Pay By Credit" method with the Marketplace eligibility rules
 * added on top. Bound over the B2B class in the container (the same
 * rebinding pattern used for product types), so the method code stays
 * `paybycredit` and the B2B package itself is not edited.
 *
 * On top of B2B's own checks (method enabled, credit feature on, stockable
 * cart, active credit account) it requires: the B2B Suite enabled, exactly
 * one company resolved without guessing (never `companies->first()`), an
 * EGP cart and EGP credit account, and an active Marketplace payment policy.
 */
class MarketplacePayByCredit extends PayByCredit
{
    /**
     * Same copy as B2B, but "insufficient credit" follows the Marketplace hard
     * limit (allow_exceed_limit is never honoured for Marketplace orders).
     */
    public function getDescription()
    {
        $credit = $this->companyCredit();

        if ($credit && $this->creditManager->availableCredit($credit) < (float) $this->cart->base_grand_total) {
            return trans('b2b::app.shop.checkout.pay-by-credit.insufficient', [
                'available' => core()->formatBasePrice($this->creditManager->availableCredit($credit)),
            ]);
        }

        return $this->getConfigData('description');
    }

    /**
     * The active company credit account backing the current cart, or null.
     */
    protected function companyCredit()
    {
        if (! $this->cart) {
            $this->setCart();
        }

        if (
            ! $this->getConfigData('active')
            || ! $this->cart
            || ! $this->cart->hasOnlyStockableItems()
            || ! (bool) core()->getConfigData('b2b.general.settings.active')
            || ! $this->creditManager->isActive()
        ) {
            return null;
        }

        if (
            $this->cart->base_currency_code !== FinancialCurrency::EGP->value
            || $this->cart->cart_currency_code !== FinancialCurrency::EGP->value
        ) {
            return null;
        }

        try {
            $company = app(MarketplaceCompanyResolver::class)->resolve($this->cart->customer, $this->cart->company_id ?? null);

            app(MarketplaceCreditArrangementService::class)->activePolicy($company);
        } catch (Throwable) {
            return null;
        }

        $credit = $this->creditManager->find($company->id);

        if (
            ! $credit
            || ! $credit->status
            || $credit->credit_currency_code !== FinancialCurrency::EGP->value
        ) {
            return null;
        }

        return $credit;
    }
}
