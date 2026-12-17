<?php

use Illuminate\Http\Request;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Webkul\B2BSuite\Helpers\CreditManager;
use Webkul\B2BSuite\Listeners\Order as B2BOrderListener;
use Webkul\B2BSuite\Models\CompanyCredit;
use Webkul\B2BSuite\Models\CompanyCreditTransaction;
use Webkul\B2BSuite\Models\Customer as B2BCustomer;
use Webkul\B2BSuite\Payment\PayByCredit;
use Webkul\Checkout\Facades\Cart as CartFacade;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartPayment;
use Webkul\Core\Models\Channel;
use Webkul\Marketplace\DataTypes\EgpAmount;
use Webkul\Marketplace\Exceptions\MarketplaceCreditException;
use Webkul\Marketplace\Exceptions\MarketplaceFinancializationException;
use Webkul\Marketplace\Http\Middleware\EnsureMarketplaceCreditCheckout;
use Webkul\Marketplace\Listeners\ChargeCompanyCreditOnce;
use Webkul\Marketplace\Listeners\CreateMarketplacePaymentPlan;
use Webkul\Marketplace\Models\CompanyPaymentPolicy;
use Webkul\Marketplace\Models\PaymentPlan;
use Webkul\Marketplace\Payment\MarketplacePayByCredit;
use Webkul\Marketplace\Services\MarketplaceCompanyPaymentPolicyService;
use Webkul\Marketplace\Services\MarketplaceCreditArrangementService;
use Webkul\Marketplace\Services\MarketplaceCreditValidationService;
use Webkul\Marketplace\Services\MarketplacePaymentPlanService;
use Webkul\Marketplace\Services\MarketplacePaymentService;
use Webkul\Paymob\Payment\Paymob;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;

uses(TestCase::class);

/**
 * PayByCredit checkout (Full Payment / Payment Terms) and Paymob isolation.
 * Runs on the dedicated test database (.env.testing) inside a rolled-back
 * transaction per test (Tests\TestCase uses DatabaseTransactions).
 */
function pbcConfig(string $code, string $value): void
{
    if (str_starts_with($code, 'b2b.')) {
        Config::set(substr($code, 4), $value === '1');
    }

    DB::table('core_config')->where('code', $code)->delete();

    DB::table('core_config')->insert([
        'code'         => $code,
        'value'        => $value,
        'channel_code' => str_starts_with($code, 'b2b.') || str_starts_with($code, 'sales.payment_methods.') ? core()->getRequestedChannelCode() : null,
        'locale_code'  => null,
        'created_at'   => now(),
        'updated_at'   => now(),
    ]);

    /**
     * Bagisto's config repository caches lookups; written directly above,
     * so drop that cache for the new value to be read.
     */
    cache()->flush();
}

function pbcEnable(): void
{
    pbcConfig('b2b.general.settings.active', '1');
    pbcConfig('b2b.credit.settings.active', '1');
    pbcConfig('sales.payment_methods.paybycredit.active', '1');
}

function pbcCustomer(string $type): B2BCustomer
{
    return B2BCustomer::create([
        'first_name'        => 'Pay',
        'last_name'         => 'ByCredit',
        'email'             => 'pbc-'.str()->uuid().'@example.test',
        'password'          => bcrypt('test-password'),
        'customer_group_id' => 2,
        'channel_id'        => 1,
        'status'            => 1,
        'is_verified'       => 1,
        'type'              => $type,
    ]);
}

function pbcCredit(B2BCustomer $company, string $limit, string $outstanding = '0.0000', bool $status = true, bool $allowExceedLimit = false): CompanyCredit
{
    return CompanyCredit::create([
        'company_id'           => $company->id,
        'credit_currency_code' => 'EGP',
        'credit_limit'         => $limit,
        'outstanding_balance'  => $outstanding,
        'allow_exceed_limit'   => $allowExceedLimit,
        'status'               => $status,
    ]);
}

function pbcPolicy(B2BCustomer $company, int $maxTermDays = 90, bool $installmentsAllowed = true, int $maxInstallments = 3, bool $active = true): CompanyPaymentPolicy
{
    return app(MarketplaceCompanyPaymentPolicyService::class)->createOrUpdate($company, $maxTermDays, $installmentsAllowed, $maxInstallments, $active);
}

function pbcCart(B2BCustomer $customer, string $grandTotal = '1000.0000', string $method = 'paybycredit', string $currency = 'EGP'): Cart
{
    $cart = new Cart;
    $cart->forceFill([
        'customer_id'           => $customer->id,
        'customer_email'        => $customer->email,
        'customer_first_name'   => $customer->first_name,
        'customer_last_name'    => $customer->last_name,
        'is_guest'              => 0,
        'is_active'             => 1,
        'channel_id'            => 1,
        'global_currency_code'  => $currency,
        'base_currency_code'    => $currency,
        'channel_currency_code' => $currency,
        'cart_currency_code'    => $currency,
        'items_count'           => 0,
        'items_qty'             => 0,
        'grand_total'           => $grandTotal,
        'base_grand_total'      => $grandTotal,
        'sub_total'             => $grandTotal,
        'base_sub_total'        => $grandTotal,
    ])->save();

    $payment = new CartPayment;
    $payment->method = $method;
    $payment->cart_id = $cart->id;
    $payment->save();

    return $cart->fresh();
}

function pbcOrder(B2BCustomer $customer, string $grandTotal, string $method = 'paybycredit', ?Cart $cart = null): Order
{
    $order = Order::create([
        'increment_id'                  => 'PBC-'.str()->upper(str()->random(12)),
        'status'                        => Order::STATUS_PENDING,
        'is_guest'                      => false,
        'customer_id'                   => $customer->id,
        'customer_type'                 => $customer::class,
        'customer_email'                => $customer->email,
        'customer_first_name'           => $customer->first_name,
        'customer_last_name'            => $customer->last_name,
        'channel_id'                    => 1,
        'channel_type'                  => Channel::class,
        'channel_name'                  => 'Default',
        'base_currency_code'            => 'EGP',
        'channel_currency_code'         => 'EGP',
        'order_currency_code'           => 'EGP',
        'total_item_count'              => 1,
        'total_qty_ordered'             => 1,
        'base_sub_total'                => $grandTotal,
        'sub_total'                     => $grandTotal,
        'base_discount_amount'          => '0.0000',
        'discount_amount'               => '0.0000',
        'base_shipping_amount'          => '0.0000',
        'shipping_amount'               => '0.0000',
        'base_shipping_discount_amount' => '0.0000',
        'shipping_discount_amount'      => '0.0000',
        'base_shipping_tax_amount'      => '0.0000',
        'shipping_tax_amount'           => '0.0000',
        'base_tax_amount'               => '0.0000',
        'tax_amount'                    => '0.0000',
        'base_grand_total'              => $grandTotal,
        'grand_total'                   => $grandTotal,
        'cart_id'                       => $cart?->id,
    ]);

    OrderPayment::create([
        'order_id' => $order->id,
        'method'   => $method,
    ]);

    return $order->fresh(['payment']);
}

/**
 * The PayByCredit method instance the checkout would see for this cart.
 */
function pbcMethodFor(Cart $cart): PayByCredit
{
    $method = app(PayByCredit::class);

    (fn () => $this->cart = $cart)->call($method);

    return $method;
}

/**
 * Run the credit-charge and payment-plan listeners the way
 * OrderRepository does: inside one order transaction.
 */
function pbcPlaceOrderListeners(Order $order): void
{
    DB::transaction(function () use ($order) {
        app(B2BOrderListener::class)->afterCreated($order);
        app(CreateMarketplacePaymentPlan::class)->handle($order);
    });
}

function pbcPurchaseCount(CompanyCredit $credit, Order $order): int
{
    return CompanyCreditTransaction::query()
        ->where('company_credit_id', $credit->id)
        ->where('operation', CompanyCreditTransaction::OPERATION_PURCHASED)
        ->where('order_id', $order->id)
        ->count();
}

function pbcPlaceOrderRequest(): Request
{
    $request = Request::create('/api/checkout/onepage/orders', 'POST');

    $route = new LaravelRoute('POST', 'api/checkout/onepage/orders', []);
    $route->name('shop.checkout.onepage.orders.store');

    $request->setRouteResolver(fn () => $route);

    return $request;
}

// --- Wiring ------------------------------------------------------------------

it('keeps the paybycredit code while binding the Marketplace eligibility rules and the idempotent credit charge', function () {
    expect(app(PayByCredit::class))->toBeInstanceOf(MarketplacePayByCredit::class)
        ->and(app(PayByCredit::class)->getCode())->toBe('paybycredit')
        ->and(app(B2BOrderListener::class))->toBeInstanceOf(ChargeCompanyCreditOnce::class)
        ->and(config('payment_methods.paybycredit.class'))->toBe(PayByCredit::class)
        ->and(config('payment_methods.paymob.class'))->toBe(Paymob::class);
});

// --- 1. Availability -----------------------------------------------------

it('offers PayByCredit only with an active company credit account, EGP and an active payment policy', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    pbcPolicy($company);
    $cart = pbcCart($company);

    expect(pbcMethodFor($cart)->isAvailable())->toBeFalse();

    $credit = pbcCredit($company, '5000.0000', status: false);
    expect(pbcMethodFor($cart)->isAvailable())->toBeFalse();

    $credit->forceFill(['status' => true])->save();
    expect(pbcMethodFor($cart)->isAvailable())->toBeTrue();

    CompanyPaymentPolicy::where('company_id', $company->id)->update(['is_active' => false]);
    expect(pbcMethodFor($cart)->isAvailable())->toBeFalse();

    CompanyPaymentPolicy::where('company_id', $company->id)->update(['is_active' => true]);
    $usdCart = pbcCart($company, currency: 'USD');
    expect(pbcMethodFor($usdCart)->isAvailable())->toBeFalse();

    pbcConfig('b2b.credit.settings.active', '0');
    expect(pbcMethodFor($cart)->isAvailable())->toBeFalse();
});

// --- 2. Company membership -------------------------------------------------

it('rejects PayByCredit for a customer with zero or multiple company memberships instead of picking one', function () {
    pbcEnable();
    $companyA = pbcCustomer('company');
    $companyB = pbcCustomer('company');
    pbcCredit($companyA, '5000.0000');
    pbcCredit($companyB, '5000.0000');
    pbcPolicy($companyA);
    pbcPolicy($companyB);

    $member = pbcCustomer('user');
    $member->companies()->attach([$companyA->id, $companyB->id]);
    $cart = pbcCart($member);

    expect(pbcMethodFor($cart)->isAvailable())->toBeFalse();

    $loner = pbcCustomer('user');
    expect(pbcMethodFor(pbcCart($loner))->isAvailable())->toBeFalse();

    $order = pbcOrder($member, '500.0000', cart: $cart);

    expect(fn () => pbcPlaceOrderListeners($order))
        ->toThrow(MarketplaceFinancializationException::class, 'multiple B2B companies');

    expect(PaymentPlan::where('order_id', $order->id)->exists())->toBeFalse()
        ->and(CompanyCreditTransaction::where('order_id', $order->id)->exists())->toBeFalse();

    $singleMember = pbcCustomer('user');
    $singleMember->companies()->attach($companyA->id);
    expect(pbcMethodFor(pbcCart($singleMember))->isAvailable())->toBeTrue();
});

// --- 3. Full Payment ---------------------------------------------------------

it('creates exactly one installment for Full Payment, due on the policy term', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    $credit = pbcCredit($company, '5000.0000');
    pbcPolicy($company, maxTermDays: 60, installmentsAllowed: true, maxInstallments: 3);
    $cart = pbcCart($company, '1200.0000');

    $service = app(MarketplaceCreditArrangementService::class);
    $service->remember($cart->id, $service->validate($company, MarketplaceCreditArrangementService::FULL_PAYMENT, 30, 3));

    $order = pbcOrder($company, '1200.0000', cart: $cart);
    pbcPlaceOrderListeners($order);

    $plan = PaymentPlan::with('installments')->where('order_id', $order->id)->sole();

    expect($plan->installments)->toHaveCount(1)
        ->and((int) $plan->approved_term_days)->toBe(60)
        ->and($plan->due_date->toDateString())->toBe(now()->addDays(60)->toDateString())
        ->and(EgpAmount::toMinorUnits((string) $plan->installments->first()->amount))->toBe(EgpAmount::toMinorUnits('1200.0000'))
        ->and(pbcPurchaseCount($credit, $order))->toBe(1)
        ->and(EgpAmount::toMinorUnits((string) $credit->fresh()->outstanding_balance))->toBe(EgpAmount::toMinorUnits('1200.0000'));
});

// --- 4. Payment Terms --------------------------------------------------------

it('creates the selected Payment Terms plan with evenly scheduled installments', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    pbcCredit($company, '5000.0000');
    pbcPolicy($company, maxTermDays: 90, installmentsAllowed: true, maxInstallments: 3);
    $cart = pbcCart($company, '1000.0000');

    $service = app(MarketplaceCreditArrangementService::class);
    $options = $service->optionsFor($company);

    expect($options['payment_terms']['term_days'])->toBe([15, 30, 45, 60, 90])
        ->and($options['payment_terms']['installments'])->toBe([1, 2, 3])
        ->and($options['full_payment']['term_days'])->toBe(90);

    $service->remember($cart->id, $service->validate($company, MarketplaceCreditArrangementService::PAYMENT_TERMS, 60, 3));

    $order = pbcOrder($company, '1000.0000', cart: $cart);
    pbcPlaceOrderListeners($order);

    $plan = PaymentPlan::with('installments')->where('order_id', $order->id)->sole();
    $installments = $plan->installments->sortBy('installment_number')->values();

    expect((int) $plan->approved_term_days)->toBe(60)
        ->and((int) $plan->requested_term_days)->toBe(60)
        ->and($installments)->toHaveCount(3)
        ->and($installments->pluck('due_date')->map->toDateString()->all())->toBe([
            now()->addDays(20)->toDateString(),
            now()->addDays(40)->toDateString(),
            now()->addDays(60)->toDateString(),
        ])
        ->and($installments->sum(fn ($i) => EgpAmount::toMinorUnits((string) $i->amount)))->toBe(EgpAmount::toMinorUnits('1000.0000'))
        ->and(EgpAmount::toMinorUnits((string) $installments[2]->amount))->toBe(33334);
});

// --- 5. Forged / unauthorized terms ---------------------------------------

it('rejects forged, unauthorized or expired payment terms on the backend', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    $credit = pbcCredit($company, '5000.0000');
    pbcPolicy($company, maxTermDays: 60, installmentsAllowed: false, maxInstallments: 1);
    $service = app(MarketplaceCreditArrangementService::class);

    $forged = [
        ['payment_terms', 120, 1],   // beyond the approved maximum term
        ['payment_terms', 75, 1],    // not a permitted term option
        ['payment_terms', 30, 2],    // installments disabled by the policy
        ['payment_terms', '30.5', 1],
        ['payment_terms', -30, 1],
        ['payment_terms', null, 1],
        ['net_365', 30, 1],          // unknown arrangement
        [null, null, null],
    ];

    foreach ($forged as [$arrangement, $term, $installments]) {
        expect(fn () => $service->validate($company, $arrangement, $term, $installments))
            ->toThrow(MarketplaceCreditException::class);
    }

    /**
     * A tampered stored selection never reaches the plan service.
     */
    $cart = pbcCart($company, '500.0000');
    session()->put('marketplace.credit_arrangement', [
        'cart_id'      => $cart->id,
        'arrangement'  => 'payment_terms',
        'term_days'    => 365,
        'installments' => 12,
    ]);
    $order = pbcOrder($company, '500.0000', cart: $cart);

    expect(fn () => pbcPlaceOrderListeners($order))->toThrow(MarketplaceCreditException::class);
    expect(PaymentPlan::where('order_id', $order->id)->exists())->toBeFalse()
        ->and(pbcPurchaseCount($credit, $order))->toBe(0);

    /**
     * A once-valid choice becomes invalid when the policy is later disabled
     * or its maximum term shortened before the order is placed.
     */
    $cart2 = pbcCart($company, '500.0000');
    $service->remember($cart2->id, $service->validate($company, 'payment_terms', 60, 1));
    pbcPolicy($company, maxTermDays: 30, installmentsAllowed: false, maxInstallments: 1);
    $order2 = pbcOrder($company, '500.0000', cart: $cart2);

    expect(fn () => pbcPlaceOrderListeners($order2))->toThrow(MarketplaceCreditException::class, 'not permitted');

    pbcPolicy($company, maxTermDays: 60, installmentsAllowed: false, maxInstallments: 1, active: false);
    expect(fn () => $service->validate($company, 'full_payment'))->toThrow(MarketplaceCreditException::class, 'no active payment policy');
});

// --- 6. Credit limit at order placement ---------------------------------

it('enforces the hard credit limit during order placement and rolls back the credit charge', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    $credit = pbcCredit($company, '1000.0000', '400.0000', allowExceedLimit: true);
    pbcPolicy($company);
    $cart = pbcCart($company, '700.0000');
    $service = app(MarketplaceCreditArrangementService::class);
    $service->remember($cart->id, $service->validate($company, 'full_payment'));

    /**
     * Pre-flight on Bagisto's place-order route returns a clear 422.
     */
    CartFacade::shouldReceive('getCart')->andReturn($cart);
    $response = app(EnsureMarketplaceCreditCheckout::class)->handle(pbcPlaceOrderRequest(), fn () => response('passed'));
    expect($response->getStatusCode())->toBe(422)
        ->and($response->getData(true)['message'])->toContain('exceeds its approved credit limit');

    /**
     * And the authoritative check inside the order transaction.
     */
    $order = pbcOrder($company, '700.0000', cart: $cart);

    expect(fn () => pbcPlaceOrderListeners($order))
        ->toThrow(MarketplaceCreditException::class, 'exceeds its approved credit limit');

    expect(PaymentPlan::where('order_id', $order->id)->exists())->toBeFalse()
        ->and(pbcPurchaseCount($credit, $order))->toBe(0)
        ->and(EgpAmount::toMinorUnits((string) $credit->fresh()->outstanding_balance))->toBe(EgpAmount::toMinorUnits('400.0000'));

    $withinLimit = pbcOrder($company, '600.0000', cart: $cart);
    pbcPlaceOrderListeners($withinLimit);

    expect(EgpAmount::toMinorUnits((string) $credit->fresh()->outstanding_balance))->toBe(EgpAmount::toMinorUnits('1000.0000'));
});

it('requires a stored arrangement before a PayByCredit order is placed', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    pbcCredit($company, '5000.0000');
    pbcPolicy($company);
    $cart = pbcCart($company, '700.0000');

    CartFacade::shouldReceive('getCart')->andReturn($cart);
    $middleware = app(EnsureMarketplaceCreditCheckout::class);

    $response = $middleware->handle(pbcPlaceOrderRequest(), fn () => response('passed'));
    expect($response->getStatusCode())->toBe(422);

    $service = app(MarketplaceCreditArrangementService::class);
    $service->remember($cart->id, $service->validate($company, 'payment_terms', 30, 2));

    expect($middleware->handle(pbcPlaceOrderRequest(), fn () => response('passed'))->getContent())->toBe('passed');
});

// --- 7. Idempotency ----------------------------------------------------------

it('does not duplicate the payment plan or the credit charge when order events repeat', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    $credit = pbcCredit($company, '5000.0000');
    pbcPolicy($company);
    $cart = pbcCart($company, '900.0000');
    $service = app(MarketplaceCreditArrangementService::class);
    $service->remember($cart->id, $service->validate($company, 'payment_terms', 45, 3));

    $order = pbcOrder($company, '900.0000', cart: $cart);

    pbcPlaceOrderListeners($order);
    pbcPlaceOrderListeners($order);
    pbcPlaceOrderListeners($order);

    expect(PaymentPlan::where('order_id', $order->id)->count())->toBe(1)
        ->and(PaymentPlan::where('order_id', $order->id)->sole()->installments()->count())->toBe(3)
        ->and(pbcPurchaseCount($credit, $order))->toBe(1)
        ->and(EgpAmount::toMinorUnits((string) $credit->fresh()->outstanding_balance))->toBe(EgpAmount::toMinorUnits('900.0000'));

    /**
     * Later policy changes do not break a repeated event for an existing plan.
     */
    pbcPolicy($company, maxTermDays: 15, installmentsAllowed: false, maxInstallments: 1);
    pbcPlaceOrderListeners($order);

    expect((int) PaymentPlan::where('order_id', $order->id)->sole()->approved_term_days)->toBe(45);
});

it('keeps manual payment recording and installment allocation working on a checkout-created plan', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    $credit = pbcCredit($company, '5000.0000');
    pbcPolicy($company);
    $cart = pbcCart($company, '1000.0000');
    $service = app(MarketplaceCreditArrangementService::class);
    $service->remember($cart->id, $service->validate($company, 'payment_terms', 30, 2));
    $order = pbcOrder($company, '1000.0000', cart: $cart);
    pbcPlaceOrderListeners($order);

    $plan = PaymentPlan::with('installments')->where('order_id', $order->id)->sole();
    $payments = app(MarketplacePaymentService::class);
    $payment = $payments->recordPayment($company, '1000.0000', now()->toDateString(), 'BANK-1');

    foreach ($plan->installments as $installment) {
        $payments->allocate($payment, $installment, (string) $installment->amount);
    }

    expect($plan->fresh()->status)->toBe('completed')
        ->and(EgpAmount::toMinorUnits((string) $credit->fresh()->outstanding_balance))->toBe(0);
});

// --- 8 & 9. Paymob isolation -------------------------------------------------

it('never invokes Marketplace credit or payment-plan services for a Paymob order', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    $credit = pbcCredit($company, '5000.0000');
    pbcPolicy($company);

    $this->mock(MarketplacePaymentPlanService::class)->shouldNotReceive('createForOrder');
    $this->mock(MarketplaceCreditValidationService::class)->shouldNotReceive('assertProjectedExposureWithinLimit');
    $this->partialMock(CreditManager::class)->shouldNotReceive('purchase');

    $cart = pbcCart($company, '700.0000', 'paymob');
    $order = pbcOrder($company, '700.0000', 'paymob', $cart);

    pbcPlaceOrderListeners($order);

    expect(PaymentPlan::where('order_id', $order->id)->exists())->toBeFalse()
        ->and(CompanyCreditTransaction::where('order_id', $order->id)->exists())->toBeFalse()
        ->and(EgpAmount::toMinorUnits((string) $credit->fresh()->outstanding_balance))->toBe(0);

    /**
     * The place-order pre-flight lets Paymob through untouched.
     */
    CartFacade::shouldReceive('getCart')->andReturn($cart);
    expect(app(EnsureMarketplaceCreditCheckout::class)->handle(pbcPlaceOrderRequest(), fn () => response('passed'))->getContent())->toBe('passed');
});

it('keeps Paymob registered, available without company credit and redirecting to its gateway route', function () {
    pbcConfig('b2b.credit.settings.active', '0');

    $customer = pbcCustomer('user');
    $paymob = app(config('payment_methods.paymob.class'));
    (fn () => $this->cart = pbcCart($customer, '300.0000', 'paymob'))->call($paymob);

    expect($paymob)->toBeInstanceOf(Paymob::class)
        ->and($paymob->getCode())->toBe('paymob')
        ->and($paymob->isAvailable())->toBeTruthy()
        ->and($paymob->getRedirectUrl())->toBe(route('paymob.redirect'));
});

it('does not create an order from a failed, cancelled or repeated Paymob callback', function () {
    $orders = Order::count();

    $this->get(route('paymob.callback', ['success' => 'false', 'id' => 'TEST-1']))
        ->assertRedirect(route('shop.checkout.cart.index'));

    /**
     * success=true without the cart this session started payment for (a
     * replayed or repeated callback after the first one consumed it).
     */
    $this->get(route('paymob.callback', ['success' => 'true', 'id' => 'TEST-2']))
        ->assertRedirect(route('shop.checkout.cart.index'));

    expect(Order::count())->toBe($orders);
});

// --- Multi-vendor orders and Cash On Delivery -------------------------------

function pbcVendor(string $name): Webkul\Marketplace\Models\Vendor
{
    return Webkul\Marketplace\Models\Vendor::create([
        'name'   => $name,
        'slug'   => str()->slug($name).'-'.str()->lower(str()->random(6)),
        'email'  => str()->uuid().'@example.test',
        'status' => Webkul\Marketplace\Enums\VendorStatus::ACTIVE->value,
    ]);
}

function pbcVendorItem(Order $order, Webkul\Marketplace\Models\Vendor $vendor, string $sku, string $total): void
{
    Webkul\Sales\Models\OrderItem::create([
        'order_id'     => $order->id,
        'sku'          => $sku,
        'type'         => 'simple',
        'name'         => $sku,
        'qty_ordered'  => 1,
        'price'        => $total,
        'base_price'   => $total,
        'total'        => $total,
        'base_total'   => $total,
        'product_id'   => null,
        'product_type' => Webkul\Product\Models\Product::class,
        'additional'   => [
            'marketplace' => [
                'vendor_id'    => $vendor->id,
                'vendor_name'  => $vendor->name,
                'vendor_sku'   => $sku,
                'vendor_price' => $total,
            ],
        ],
    ]);
}

it('creates one payment plan for the whole multi-vendor order and shows each vendor only its own items', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    $credit = pbcCredit($company, '10000.0000');
    pbcPolicy($company);
    $vendorA = pbcVendor('Vendor A');
    $vendorB = pbcVendor('Vendor B');

    $cart = pbcCart($company, '1980.0000');
    $service = app(MarketplaceCreditArrangementService::class);
    $service->remember($cart->id, $service->validate($company, 'payment_terms', 30, 2));

    $order = pbcOrder($company, '1980.0000', cart: $cart);
    pbcVendorItem($order, $vendorA, 'A-HANDBAG', '450.0000');
    pbcVendorItem($order, $vendorB, 'B-TOTE', '180.0000');
    pbcVendorItem($order, $vendorB, 'B-SUITCASE', '1350.0000');

    pbcPlaceOrderListeners($order);

    $plan = PaymentPlan::with('installments')->where('order_id', $order->id)->sole();
    $vendorOrders = app(Webkul\Marketplace\Services\VendorOrderService::class);

    expect(PaymentPlan::where('order_id', $order->id)->count())->toBe(1)
        ->and((int) $plan->approved_term_days)->toBe(30)
        ->and($plan->installments->map(fn ($i) => EgpAmount::toMinorUnits((string) $i->amount))->all())->toBe([99000, 99000])
        ->and(pbcPurchaseCount($credit, $order))->toBe(1)
        ->and(EgpAmount::toMinorUnits((string) $credit->fresh()->outstanding_balance))->toBe(EgpAmount::toMinorUnits('1980.0000'))
        ->and($vendorOrders->getVendorOrderItems($vendorA, $order)->pluck('sku')->all())->toBe(['A-HANDBAG'])
        ->and($vendorOrders->getVendorOrderItems($vendorB, $order)->pluck('sku')->sort()->values()->all())->toBe(['B-SUITCASE', 'B-TOTE']);

    /**
     * Admin and buyer see every installment; a vendor sees the term only,
     * never installment amounts that include other vendors' items.
     */
    $full = view('marketplace::payment-plan.summary', ['order' => $order])->render();
    $vendorView = view('marketplace::payment-plan.summary', ['order' => $order, 'showInstallments' => false])->render();

    expect($full)->toContain('30')->toContain('990.00')
        ->and($vendorView)->toContain('30')->not->toContain('990.00');
});

it('places a multi-vendor Cash On Delivery order without credit checks, credit charge or payment plan', function () {
    pbcEnable();
    $company = pbcCustomer('company');
    $credit = pbcCredit($company, '100.0000');
    pbcPolicy($company);
    $vendorA = pbcVendor('Vendor A');
    $vendorB = pbcVendor('Vendor B');

    /**
     * Far above the 100 EGP credit limit: irrelevant for Cash On Delivery.
     */
    $cart = pbcCart($company, '460.0000', 'cashondelivery');
    CartFacade::shouldReceive('getCart')->andReturn($cart);

    expect(app(EnsureMarketplaceCreditCheckout::class)->handle(pbcPlaceOrderRequest(), fn () => response('passed'))->getContent())->toBe('passed');

    $order = pbcOrder($company, '460.0000', 'cashondelivery', $cart);
    pbcVendorItem($order, $vendorA, 'A-WALLET', '280.0000');
    pbcVendorItem($order, $vendorB, 'B-TOTE', '180.0000');

    pbcPlaceOrderListeners($order);

    expect(PaymentPlan::where('order_id', $order->id)->exists())->toBeFalse()
        ->and(CompanyCreditTransaction::where('order_id', $order->id)->exists())->toBeFalse()
        ->and(EgpAmount::toMinorUnits((string) $credit->fresh()->outstanding_balance))->toBe(0)
        ->and(trim(view('marketplace::payment-plan.summary', ['order' => $order])->render()))->toBe('');
});
