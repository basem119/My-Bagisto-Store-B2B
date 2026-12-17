<?php

namespace Webkul\Marketplace\Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Webkul\B2BSuite\Models\Customer as B2BCustomer;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Marketplace\Enums\VendorProductStatus;
use Webkul\Marketplace\Enums\VendorStatus;
use Webkul\Marketplace\Enums\VendorType;
use Webkul\Marketplace\Enums\VendorUserRole;
use Webkul\Marketplace\Enums\VendorUserStatus;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Models\VendorAdmin;
use Webkul\Marketplace\Models\VendorUser;
use Webkul\B2BSuite\Helpers\CreditManager;
use Webkul\Marketplace\Services\MarketplaceCompanyPaymentPolicyService;
use Webkul\Marketplace\Services\ProductOwnershipService;
use Webkul\Marketplace\Services\VendorOperatorService;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

/**
 * Local-only QA data for manual testing (E5). Never runs in production.
 *
 *   php artisan db:seed --class="Webkul\Marketplace\Database\Seeders\MarketplaceQaSeeder"
 *
 * Idempotent: every record is found by its email / slug / SKU and updated, so
 * running it again resets the QA accounts to the documented passwords. It
 * writes records directly instead of going through the vendor application
 * flow, so no notification emails are sent. Logins: docs/TESTING.md.
 */
class MarketplaceQaSeeder extends Seeder
{
    /**
     * Shared password for every QA account. Local QA only: the seeder refuses
     * to run outside the local and testing environments.
     */
    public const PASSWORD = 'BagHubQA-2026!';

    public const ADMIN_EMAIL = 'qa-admin@baghub.test';

    public const VENDOR_OWNER_EMAIL = 'qa-vendor-owner@baghub.test';

    public const VENDOR_CONSOLE_EMAIL = 'qa-vendor-console@baghub.test';

    public const COMPANY_BUYER_EMAIL = 'qa-company-buyer@baghub.test';

    public const CUSTOMER_EMAIL = 'qa-customer@baghub.test';

    public const VENDOR_SLUG = 'baghub-qa-vendor';

    /**
     * Second QA vendor, for multi-vendor orders.
     */
    public const VENDOR_TWO_OWNER_EMAIL = 'qa-vendor2-owner@baghub.test';

    public const VENDOR_TWO_CONSOLE_EMAIL = 'qa-vendor2-console@baghub.test';

    public const VENDOR_TWO_SLUG = 'baghub-qa-supplier-2';

    /**
     * PayByCredit limit (EGP) for the QA company buyer.
     */
    public const COMPANY_CREDIT_LIMIT = 20000;

    /**
     * Sample bags owned by the QA vendor: sku => [en name, ar name, price EGP, stock].
     */
    public const PRODUCTS = [
        'QA-BAG-001' => ['Women\'s Leather Handbag, Black', 'حقيبة يد نسائية جلد، أسود', 450, 120],
        'QA-BAG-002' => ['School Backpack 18 inch, Navy', 'حقيبة ظهر مدرسية 18 بوصة، كحلي', 320, 200],
        'QA-BAG-003' => ['Travel Duffel Bag 55 cm', 'حقيبة سفر 55 سم', 610, 80],
        'QA-BAG-004' => ['Men\'s Bifold Wallet, Brown', 'محفظة رجالي، بني', 140, 300],
    ];

    /**
     * Sample products owned by the second QA vendor.
     */
    public const PRODUCTS_TWO = [
        'QA-SUP-001' => ['Laptop Messenger Bag 15 inch, Grey', 'حقيبة لابتوب 15 بوصة، رمادي', 520, 90],
        'QA-SUP-002' => ['Canvas Tote Bag, Beige', 'حقيبة قماش، بيج', 180, 250],
        'QA-SUP-003' => ['Hard-Shell Suitcase 24 inch, Black', 'حقيبة سفر صلبة 24 بوصة، أسود', 1350, 40],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'MarketplaceQaSeeder only runs in the local or testing environment (APP_ENV='.app()->environment().'). It never runs in production.'
            );
        }

        DB::transaction(function () {
            $this->seedAdmin();

            $owner = $this->customer(self::VENDOR_OWNER_EMAIL, 'QA', 'Vendor Owner', 'user');
            $vendor = $this->seedVendor($owner);

            $this->seedConsoleAccount($vendor);

            $ownerTwo = $this->customer(self::VENDOR_TWO_OWNER_EMAIL, 'QA', 'Supplier Two Owner', 'user');
            $vendorTwo = $this->seedVendor($ownerTwo, self::VENDOR_TWO_SLUG, 'BagHub QA Supplier 2', self::VENDOR_TWO_OWNER_EMAIL);

            $this->seedConsoleAccount($vendorTwo, self::VENDOR_TWO_CONSOLE_EMAIL, 'QA Supplier 2 Console');

            $companyBuyer = $this->customer(self::COMPANY_BUYER_EMAIL, 'QA', 'Company Buyer', 'company');
            $this->seedCompanyCredit($companyBuyer);
            $this->customer(self::CUSTOMER_EMAIL, 'QA', 'Customer', 'user');

            /**
             * `db:seed` unguards every model, which makes Bagisto's own
             * product update mass-assign request-only keys (channel, locale)
             * as columns. Product writes go through Bagisto's repository, so
             * restore the normal guarding just for them.
             */
            $wasUnguarded = Model::isUnguarded();

            Model::reguard();

            try {
                $this->seedProducts($vendor);
                $this->seedProducts($vendorTwo, self::PRODUCTS_TWO);
            } finally {
                if ($wasUnguarded) {
                    Model::unguard();
                }
            }
        });

        app(ProductOwnershipService::class)->forgetOperatorCache();

        // Home page banners: store content, also safe to run on its own outside QA.
        $this->call(BagHubStorefrontSeeder::class);

        $this->command?->info('BagHub QA data ready. Logins are in docs/TESTING.md.');
    }

    protected function seedAdmin(): Admin
    {
        $role = Role::query()->where('permission_type', 'all')->orderBy('id')->first();

        if (! $role) {
            throw new RuntimeException('No full-access admin role found. Run the Bagisto installer first.');
        }

        $admin = Admin::query()->firstOrNew(['email' => self::ADMIN_EMAIL]);

        $admin->fill([
            'name' => 'QA Admin',
            'password' => bcrypt(self::PASSWORD),
            'role_id' => $role->id,
            'status' => 1,
        ])->save();

        return $admin;
    }

    protected function customer(string $email, string $firstName, string $lastName, string $type): B2BCustomer
    {
        $customer = B2BCustomer::query()->firstOrNew(['email' => $email]);

        $customer->fill([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'password' => bcrypt(self::PASSWORD),
            'customer_group_id' => $this->generalGroupId(),
            'channel_id' => core()->getDefaultChannel()->id,
            'status' => 1,
            'is_verified' => 1,
            'type' => $type,
        ])->save();

        return $customer;
    }

    /**
     * PayByCredit for the QA company buyer: the B2B credit feature switched on,
     * an active 20,000 EGP credit account and an active Marketplace payment
     * policy (up to 90 days, up to 3 installments). The credit limit is only
     * (re)set while nothing is owed, so re-running never rewrites history.
     */
    protected function seedCompanyCredit(B2BCustomer $company): void
    {
        DB::table('core_config')->updateOrInsert(
            ['code' => 'b2b.credit.settings.active', 'channel_code' => core()->getDefaultChannelCode(), 'locale_code' => null],
            ['value' => '1', 'created_at' => now(), 'updated_at' => now()],
        );

        $creditManager = app(CreditManager::class);

        $credit = $creditManager->getOrCreate($company->id);

        if ((float) $credit->outstanding_balance == 0.0) {
            $creditManager->setLimit($credit, [
                'credit_limit'         => self::COMPANY_CREDIT_LIMIT,
                'credit_currency_code' => 'EGP',
                'allow_exceed_limit'   => false,
                'status'               => true,
                'comment'              => 'QA seed',
            ]);
        }

        app(MarketplaceCompanyPaymentPolicyService::class)->createOrUpdate($company, 90, true, 3, true);
    }

    protected function seedVendor(B2BCustomer $owner, string $slug = self::VENDOR_SLUG, string $name = 'BagHub QA Vendor', string $email = self::VENDOR_OWNER_EMAIL): Vendor
    {
        $vendor = Vendor::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $name,
                'email' => $email,
                'phone' => '+20 100 000 0000',
                'type' => VendorType::REGULAR->value,
                'status' => VendorStatus::ACTIVE->value,
                'description' => 'Sample vendor for local QA. Not a real business.',
                'approved_at' => now(),
                'suspended_at' => null,
            ]
        );

        VendorUser::query()->updateOrCreate(
            ['vendor_id' => $vendor->id, 'customer_id' => $owner->id],
            ['role' => VendorUserRole::OWNER->value, 'status' => VendorUserStatus::ACTIVE->value]
        );

        return $vendor->refresh();
    }

    /**
     * Product console account: an admin user with the "Marketplace Vendor"
     * role, linked to the vendor so it only sees the vendor's own products.
     */
    protected function seedConsoleAccount(Vendor $vendor, string $email = self::VENDOR_CONSOLE_EMAIL, string $name = 'QA Vendor Console'): Admin
    {
        $operators = app(VendorOperatorService::class);

        $admin = Admin::query()->firstOrNew(['email' => $email]);

        $admin->fill([
            'name' => $name,
            'password' => bcrypt(self::PASSWORD),
            'role_id' => $operators->vendorRole()->id,
            'status' => 1,
        ])->save();

        $link = VendorAdmin::query()->where('admin_id', $admin->id)->first();

        if ($link && (int) $link->vendor_id !== (int) $vendor->id) {
            throw new RuntimeException($email.' is linked to another vendor; unlink it in the admin first.');
        }

        if (! $link) {
            $operators->link($vendor, $admin);
        }

        return $admin->refresh();
    }

    protected function seedProducts(Vendor $vendor, array $catalog = self::PRODUCTS): void
    {
        $products = app(ProductRepository::class);
        $ownership = app(ProductOwnershipService::class);
        $channel = core()->getDefaultChannel();
        $locales = $channel->locales->pluck('code')->all();

        foreach ($catalog as $sku => [$nameEn, $nameAr, $price, $stock]) {
            $product = Product::query()->where('sku', $sku)->first()
                ?? $products->create([
                    'type' => 'simple',
                    'attribute_family_id' => 1,
                    'sku' => $sku,
                ]);

            $urlKey = str($sku)->lower()->append('-', str($nameEn)->slug())->toString();

            foreach (['en' => $nameEn, 'ar' => $nameAr] as $locale => $name) {
                if (! in_array($locale, $locales, true)) {
                    continue;
                }

                Event::dispatch('catalog.product.update.before', $product->id);

                $product = $products->update([
                    'channel' => $channel->code,
                    'locale' => $locale,
                    'sku' => $sku,
                    'product_number' => $sku,
                    'name' => $name,
                    'url_key' => $urlKey,
                    'short_description' => $locale === 'ar' ? 'منتج تجريبي لاختبار BagHub.' : 'Sample product for BagHub QA.',
                    'description' => $locale === 'ar'
                        ? '<p>منتج تجريبي من بائع الاختبار. ليس منتجاً حقيقياً.</p>'
                        : '<p>Sample product from the QA vendor. Not a real listing.</p>',
                    'price' => $price,
                    'weight' => 1,
                    'status' => 1,
                    'visible_individually' => 1,
                    'new' => 1,
                    'featured' => 0,
                    'guest_checkout' => 1,
                    'channels' => [$channel->id],
                    'categories' => [],
                    'inventories' => [1 => $stock],
                ], $product->id);

                Event::dispatch('catalog.product.update.after', $product);
            }

            $ownership->assign($product->id, $vendor, VendorProductStatus::ACTIVE->value);
        }
    }

    protected function generalGroupId(): int
    {
        return (int) (CustomerGroup::query()->where('code', 'general')->value('id') ?? 2);
    }
}
