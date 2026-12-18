<?php

use Illuminate\Support\Facades\DB;
use Webkul\B2BSuite\Models\Customer as B2BCustomer;
use Webkul\Marketplace\Database\Seeders\BagHubStorefrontSeeder;
use Webkul\Marketplace\Database\Seeders\MarketplaceQaSeeder;
use Webkul\Marketplace\Enums\VendorStatus;
use Webkul\Marketplace\Enums\VendorUserRole;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Models\VendorAdmin;
use Webkul\Marketplace\Models\VendorProduct;
use Webkul\Marketplace\Services\VendorOperatorService;
use Webkul\Marketplace\Support\Brand;
use Webkul\Theme\Models\Section;
use Webkul\Product\Models\Product;
use Webkul\User\Models\Admin;

uses(Tests\TestCase::class);

function designConfig(string $code, string $value): void
{
    DB::table('core_config')->where('code', $code)->delete();

    DB::table('core_config')->insert([
        'code' => $code,
        'value' => $value,
        'channel_code' => null,
        'locale_code' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function designCompanyBuyer(): B2BCustomer
{
    return B2BCustomer::create([
        'first_name' => 'Design',
        'last_name' => 'Company',
        'email' => 'design-'.str()->uuid().'@example.test',
        'password' => bcrypt(str()->random(32)),
        'customer_group_id' => 2,
        'channel_id' => 1,
        'status' => 1,
        'is_verified' => 1,
        'type' => 'company',
    ]);
}

function designSeed(): Vendor
{
    (new MarketplaceQaSeeder)->run();

    return Vendor::where('slug', MarketplaceQaSeeder::VENDOR_SLUG)->firstOrFail();
}

// D2 / B4: buyer fee is 0% at MVP and the line is hidden.
it('hides the buyer fee line in cart and checkout when the fee rate is 0', function () {
    designConfig('marketplace.financial.company_fee_rate', '0');

    $this->actingAs(designCompanyBuyer(), 'customer');

    expect(view('marketplace::shop.checkout.company-fee')->render())
        ->not->toContain('data-marketplace-company-fee');
});

it('shows the buyer fee line when a fee rate above 0 is configured', function () {
    designConfig('marketplace.financial.company_fee_rate', '2.5');

    $this->actingAs(designCompanyBuyer(), 'customer');

    expect(view('marketplace::shop.checkout.company-fee')->render())
        ->toContain('data-marketplace-company-fee');
});

// C8: brand layer on every storefront page through Bagisto's own hooks.
it('renders the BagHub brand layer, logo and brand line on the marketplace page', function () {
    $this->get(route('marketplace.shop.index'))
        ->assertOk()
        ->assertSee('data-baghub-brand', false)
        ->assertSee('--bh-navy: #0F2D5B', false)
        ->assertSee('--bh-orange: #F97316', false)
        ->assertSee('IBM+Plex+Sans+Arabic', false)
        ->assertSee('data-baghub-logo', false)
        ->assertSee('data-baghub-footer', false)
        ->assertSee('Wholesale Made Simple');
});

it('uses the BagHub logo files in the header and footer and the BagHub app icons', function () {
    $response = $this->get(route('marketplace.shop.index'))->assertOk();

    $response
        ->assertSee(asset('themes/shop/baghub/baghub-logo-horizontal.png'), false)
        ->assertSee(asset('themes/shop/baghub/baghub-logo-horizontal-white.png'), false)
        ->assertSee('alt="BagHub"', false)
        ->assertDontSee('class="bh-wordmark"', false)
        ->assertSee('rel="apple-touch-icon" href="'.asset('themes/shop/baghub/apple-touch-icon.png').'"', false)
        ->assertSee('rel="manifest" href="'.route('marketplace.shop.manifest').'"', false);

    $favicon = Brand::favicon();

    expect($favicon)->not->toBeNull();

    $response->assertSee('rel="icon" href="'.$favicon['href'].'"', false);

    $manifest = $this->get(route('marketplace.shop.manifest'))->assertOk()->json();

    expect($manifest['short_name'])->toBe('BagHub')
        ->and(collect($manifest['icons'])->pluck('sizes')->all())->toBe(['192x192', '512x512']);
});

it('puts the BagHub banners in the home page carousel, linked to the marketplace', function () {
    (new BagHubStorefrontSeeder)->run();
    (new BagHubStorefrontSeeder)->run();

    $carousels = Section::where('channel_id', core()->getDefaultChannel()->id)
        ->where('type', Section::IMAGE_CAROUSEL)
        ->get();

    expect($carousels)->toHaveCount(1);

    $slides = $carousels->first()->translate('en')->options['images'];

    expect(collect($slides)->pluck('image')->all())->toBe([
        'themes/shop/baghub/home-banner-1-desktop.webp',
        'themes/shop/baghub/home-banner-2-desktop.webp',
    ])
        ->and($slides[0]['mobile_image'])->toBe('themes/shop/baghub/home-banner-1-mobile.webp')
        ->and(collect($slides)->pluck('link')->unique()->all())->toBe(['/marketplace']);

    foreach (['home-banner-1-desktop.webp', 'home-banner-1-mobile.webp', 'home-banner-2-desktop.webp'] as $file) {
        expect(public_path('themes/shop/baghub/'.$file))->toBeFile();
    }

    $this->get(route('shop.home.index'))
        ->assertOk()
        ->assertSee('themes/shop/baghub/home-banner-1-desktop.webp', false)
        ->assertSee('data-baghub-banners', false);
});

it('shows the Arabic banners on the Arabic storefront and the English ones in English', function () {
    expect(Brand::localizedImage('themes/shop/baghub/home-banner-1-desktop.webp', 'en'))
        ->toBe('themes/shop/baghub/home-banner-1-desktop.webp')
        ->and(Brand::localizedImage('themes/shop/baghub/home-banner-1-desktop.webp', 'ar'))
        ->toBe('themes/shop/baghub/home-banner-1-desktop-ar.webp')
        ->and(Brand::localizedImage('themes/shop/baghub/no-such-banner.webp', 'ar'))
        ->toBe('themes/shop/baghub/no-such-banner.webp');

    $arabic = Brand::homeBanners('ar');

    expect(collect($arabic)->pluck('image')->all())->toBe([
        'themes/shop/baghub/home-banner-1-desktop-ar.webp',
        'themes/shop/baghub/home-banner-2-desktop-ar.webp',
    ])->and($arabic[0]['mobile_image'])->toBe('themes/shop/baghub/home-banner-1-mobile-ar.webp');

    foreach (['home-banner-1-desktop-ar.webp', 'home-banner-1-mobile-ar.webp', 'home-banner-2-desktop-ar.webp'] as $file) {
        expect(public_path('themes/shop/baghub/'.$file))->toBeFile();
    }

    app(\Webkul\Marketplace\Services\LocalizationSetupService::class)->setup('ar');
    (new BagHubStorefrontSeeder)->run();

    $section = Section::where('channel_id', core()->getDefaultChannel()->id)
        ->where('type', Section::IMAGE_CAROUSEL)
        ->first();

    expect($section->translate('ar')->options['images'][0]['image'])->toBe('themes/shop/baghub/home-banner-1-desktop-ar.webp')
        ->and($section->translate('en')->options['images'][0]['image'])->toBe('themes/shop/baghub/home-banner-1-desktop.webp');

    $this->get(route('shop.home.index', ['locale' => 'ar']))
        ->assertOk()
        ->assertSee('themes/shop/baghub/home-banner-1-desktop-ar.webp', false);

    // The English page is covered by the test above (core() keeps the first
    // request's locale for the rest of a test, so a second request here
    // would still render Arabic).
});

// E5: the QA seeder is local-only.
it('refuses to run the QA seeder in production', function () {
    $originalEnv = app()->environment();

    app()->instance('env', 'production');

    try {
        expect(fn () => (new MarketplaceQaSeeder)->run())->toThrow(RuntimeException::class);

        expect(Admin::where('email', MarketplaceQaSeeder::ADMIN_EMAIL)->exists())->toBeFalse();
    } finally {
        app()->instance('env', $originalEnv);
    }
});

it('seeds the admin, vendor owner, console account, buyers and vendor-owned products', function () {
    $vendor = designSeed();

    $admin = Admin::where('email', MarketplaceQaSeeder::ADMIN_EMAIL)->firstOrFail();
    $console = Admin::where('email', MarketplaceQaSeeder::VENDOR_CONSOLE_EMAIL)->firstOrFail();
    $owner = B2BCustomer::where('email', MarketplaceQaSeeder::VENDOR_OWNER_EMAIL)->firstOrFail();

    expect($admin->role->permission_type)->toBe('all')
        ->and($vendor->status)->toBe(VendorStatus::ACTIVE)
        ->and($vendor->users()->where('customer_id', $owner->id)->value('role'))->toBe(VendorUserRole::OWNER)
        ->and($console->role_id)->toBe(app(VendorOperatorService::class)->vendorRole()->id)
        ->and(VendorAdmin::where('admin_id', $console->id)->value('vendor_id'))->toBe($vendor->id)
        ->and(B2BCustomer::where('email', MarketplaceQaSeeder::COMPANY_BUYER_EMAIL)->value('type'))->toBe('company')
        ->and(B2BCustomer::where('email', MarketplaceQaSeeder::CUSTOMER_EMAIL)->value('type'))->toBe('user');

    $productIds = Product::whereIn('sku', array_keys(MarketplaceQaSeeder::PRODUCTS))->pluck('id');

    expect($productIds)->toHaveCount(count(MarketplaceQaSeeder::PRODUCTS))
        ->and(VendorProduct::whereIn('product_id', $productIds)->where('vendor_id', $vendor->id)->where('status', 'active')->count())
        ->toBe(count(MarketplaceQaSeeder::PRODUCTS));

    // Running it again resets instead of duplicating.
    designSeed();

    expect(Admin::where('email', MarketplaceQaSeeder::ADMIN_EMAIL)->count())->toBe(1)
        ->and(Product::whereIn('sku', array_keys(MarketplaceQaSeeder::PRODUCTS))->count())->toBe(count(MarketplaceQaSeeder::PRODUCTS))
        ->and(VendorAdmin::where('admin_id', $console->id)->count())->toBe(1);
});

it('lists seeded vendor products on the restyled marketplace and product pages', function () {
    designSeed();

    [$name] = MarketplaceQaSeeder::PRODUCTS['QA-BAG-001'];
    $urlKey = 'qa-bag-001-'.str($name)->slug();

    $this->get(route('marketplace.shop.index'))
        ->assertOk()
        ->assertSee('bh-product-card', false)
        ->assertSee($name);

    $this->get(route('marketplace.shop.products.show', $urlKey))
        ->assertOk()
        ->assertSee('bh-vendor-chip', false)
        ->assertSee('BagHub QA Vendor')
        ->assertSee($name);
});

it('renders every vendor portal page in the BagHub portal layout', function () {
    $vendor = designSeed();

    $this->actingAs(B2BCustomer::where('email', MarketplaceQaSeeder::VENDOR_OWNER_EMAIL)->firstOrFail(), 'customer');

    foreach ([
        'marketplace.vendor.dashboard',
        'marketplace.vendor.orders.index',
        'marketplace.vendor.products.index',
        'marketplace.vendor.team.index',
        'marketplace.vendor.profile.edit',
    ] as $routeName) {
        $this->get(route($routeName, $vendor->slug))
            ->assertOk()
            ->assertSee('bh-portal__nav', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee($vendor->name);
    }
});
