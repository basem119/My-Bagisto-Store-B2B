<?php

namespace Webkul\Marketplace\Services;

use Illuminate\Database\Eloquent\Model;
use Webkul\B2BSuite\Payment\PayByCredit;
use Webkul\Marketplace\Exceptions\MarketplaceCreditException;
use Webkul\Marketplace\Exceptions\MarketplaceFinancializationException;
use Webkul\Marketplace\Models\CompanyPaymentPolicy;

/**
 * The customer's PayByCredit payment arrangement ("Full Payment" or
 * "Payment Terms") for the current cart.
 *
 * Every option is derived from the company's active Marketplace payment
 * policy (marketplace_company_payment_policies) at the moment it is used.
 * The browser only ever submits a choice; that choice is re-validated
 * against the live policy when it is stored, when the order is placed and
 * again inside the order transaction before the payment plan is created.
 * Nothing the browser sends (company, limits, policy values) is trusted.
 *
 * The selection itself is kept server-side in the session, keyed by cart id,
 * because Bagisto's cart_payment table only stores the method code.
 */
class MarketplaceCreditArrangementService
{
    public const FULL_PAYMENT = 'full_payment';

    public const PAYMENT_TERMS = 'payment_terms';

    /**
     * Standard payment-term lengths offered under "Payment Terms". Only the
     * ones within the company's approved maximum are ever offered or
     * accepted; the policy maximum itself is always included as well.
     */
    public const STANDARD_TERM_DAYS = [15, 30, 45, 60, 90, 120, 180];

    private const SESSION_KEY = 'marketplace.credit_arrangement';

    public function __construct(
        protected MarketplaceCompanyPaymentPolicyService $policyService,
    ) {}

    /**
     * The company behind a checkout cart, provided PayByCredit is currently
     * available for that cart. Resolved server-side from the authenticated
     * customer only; throws when PayByCredit does not apply.
     */
    public function checkoutCompany(?Model $cart): Model
    {
        if (! $cart || ! $cart->customer) {
            throw new MarketplaceCreditException(trans('marketplace::app.shop.checkout.credit-arrangement.unavailable'));
        }

        $method = app(PayByCredit::class);

        $method->setCart();

        if (! $method->isAvailable()) {
            throw new MarketplaceCreditException(trans('marketplace::app.shop.checkout.credit-arrangement.unavailable'));
        }

        try {
            return app(MarketplaceCompanyResolver::class)->resolve($cart->customer, $cart->company_id ?? null);
        } catch (MarketplaceFinancializationException $e) {
            throw new MarketplaceCreditException($e->getMessage(), previous: $e);
        }
    }

    /**
     * The company's active payment policy, or an exception when it has none.
     */
    public function activePolicy(Model $company): CompanyPaymentPolicy
    {
        $policy = $this->policyService->findForCompany($company);

        if (! $policy || ! $policy->is_active) {
            throw new MarketplaceCreditException("Company #{$company->id} has no active payment policy.");
        }

        return $policy;
    }

    /**
     * Term lengths (days) the policy permits under "Payment Terms".
     *
     * @return array<int, int>
     */
    public function termOptions(CompanyPaymentPolicy $policy): array
    {
        $maximum = (int) $policy->maximum_term_days;

        $terms = array_filter(self::STANDARD_TERM_DAYS, fn (int $days) => $days <= $maximum);

        if ($maximum > 0) {
            $terms[] = $maximum;
        }

        $terms = array_values(array_unique(array_filter($terms, fn (int $days) => $days > 0)));

        sort($terms);

        return $terms;
    }

    /**
     * Installment counts the policy permits under "Payment Terms".
     *
     * @return array<int, int>
     */
    public function installmentOptions(CompanyPaymentPolicy $policy): array
    {
        $maximum = $policy->installments_allowed ? max(1, (int) $policy->maximum_installments) : 1;

        return range(1, $maximum);
    }

    /**
     * Options to display for the company, all derived from its active policy.
     */
    public function optionsFor(Model $company): array
    {
        $policy = $this->activePolicy($company);

        $terms = $this->termOptions($policy);

        return [
            self::FULL_PAYMENT => [
                'available'    => true,
                'term_days'    => (int) $policy->maximum_term_days,
                'installments' => 1,
            ],
            self::PAYMENT_TERMS => [
                'available'    => ! empty($terms),
                'term_days'    => $terms,
                'installments' => $this->installmentOptions($policy),
            ],
        ];
    }

    /**
     * Validate a requested arrangement against the company's live policy and
     * return the normalized, server-derived parameters for the payment plan.
     *
     * @return array{arrangement: string, term_days: int, installments: int}
     */
    public function validate(Model $company, mixed $arrangement, mixed $termDays = null, mixed $installments = null): array
    {
        $policy = $this->activePolicy($company);

        if ($arrangement === self::FULL_PAYMENT) {
            /**
             * Full Payment: one installment for the whole amount, due on the
             * policy's approved term. Any term/installment values submitted
             * alongside it are ignored, never trusted.
             */
            return [
                'arrangement'  => self::FULL_PAYMENT,
                'term_days'    => (int) $policy->maximum_term_days,
                'installments' => 1,
            ];
        }

        if ($arrangement !== self::PAYMENT_TERMS) {
            throw new MarketplaceCreditException(trans('marketplace::app.shop.checkout.credit-arrangement.choose'));
        }

        $termDays = $this->strictInteger($termDays);
        $installments = $this->strictInteger($installments);

        if ($termDays === null || ! in_array($termDays, $this->termOptions($policy), true)) {
            throw new MarketplaceCreditException(trans('marketplace::app.shop.checkout.credit-arrangement.invalid-term'));
        }

        if ($installments === null || ! in_array($installments, $this->installmentOptions($policy), true)) {
            throw new MarketplaceCreditException(trans('marketplace::app.shop.checkout.credit-arrangement.invalid-installments'));
        }

        return [
            'arrangement'  => self::PAYMENT_TERMS,
            'term_days'    => $termDays,
            'installments' => $installments,
        ];
    }

    /**
     * Remember the customer's (already validated) choice for a cart.
     */
    public function remember(int $cartId, array $selection): void
    {
        session()->put(self::SESSION_KEY, [
            'cart_id'      => $cartId,
            'arrangement'  => $selection['arrangement'],
            'term_days'    => $selection['arrangement'] === self::PAYMENT_TERMS ? $selection['term_days'] : null,
            'installments' => $selection['arrangement'] === self::PAYMENT_TERMS ? $selection['installments'] : null,
        ]);
    }

    /**
     * The raw stored choice for a cart (must be re-validated before use), or
     * null when the customer has not chosen for this cart.
     */
    public function selectionForCart(?int $cartId): ?array
    {
        if (! $cartId || ! app()->bound('session')) {
            return null;
        }

        $selection = session()->get(self::SESSION_KEY);

        if (! is_array($selection) || (int) ($selection['cart_id'] ?? 0) !== (int) $cartId) {
            return null;
        }

        return $selection;
    }

    /**
     * Accept only genuine integers (or digit-only strings); reject floats,
     * negative numbers and anything else a browser might send.
     */
    private function strictInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^\d{1,5}$/', $value)) {
            return (int) $value;
        }

        return null;
    }
}
