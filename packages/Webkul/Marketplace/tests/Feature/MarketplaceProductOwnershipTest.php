<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\B2BSuite\Models\Customer as B2BCustomer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Marketplace\Enums\VendorStatus;
use Webkul\Marketplace\Enums\VendorType;
use Webkul\Marketplace\Exceptions\ProductOwnershipException;
use Webkul\Marketplace\Exceptions\VendorOfferValidationException;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Models\VendorProduct;
use Webkul\Marketplace\Services\MarketplaceCartService;
use Webkul\Marketplace\Services\ProductOwnershipService;
use Webkul\Marketplace\Services\VendorOperatorService;
use Webkul\Marketplace\Services\VendorService;
use Webkul\Product\Models\Product;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\User\Models\Admin;

uses(Tests\TestCase::class);

function ownershipService(): ProductOwnershipService
{
    return app(ProductOwnershipService::class);
}

function ownershipVendor(string $label, VendorStatus $status = VendorStatus::ACTIVE): Vendor
{
    return Vendor::create([
        'name' => $label,
        'slug' => str()->slug($label).'-'.str()->lower(str()->random(8)),
        'email' => str()->uuid().'@example.test',
        'status' => $status->value,
        'type' => VendorType::REGULAR->value,
    ]);
}

function ownershipSimpleProduct(): Product
{
    return (new ProductFaker)->getSimpleProductFactory()->create()->fresh();
}

function ownershipOperator(Vendor $vendor): Admin
{
    $admin = Admin::create([
        'name' => 'Operator '.$vendor->name,
        'email' => 'operator-'.str()->uuid().'@example.test',
        'password' => bcrypt(str()->random(32)),
        'role_id' => app(VendorOperatorService::class)->vendorRole()->id,
        'status' => 1,
    ]);

    app(VendorOperatorService::class)->link($vendor, $admin);

    ownershipService()->forgetOperatorCache();

    return $admin->fresh();
}

function ownershipCompanyCustomer(): B2BCustomer
{
    return B2BCustomer::create([
        'first_name' => 'Ownership',
        'last_name' => 'Company',
        'email' => 'ownership-'.str()->uuid().'@example.test',
        'password' => bcrypt(str()->random(32)),
        'customer_group_id' => 2,
        'channel_id' => 1,
        'status' => 1,
        'is_verified' => 1,
        'type' => 'company',
    ]);
}

// 1. A product can never have two owners.
it('allows exactly one owner per product and moves ownership instead of duplicating it', function () {
    $product = ownershipSimpleProduct();
    $vendorA = ownershipVendor('Owner A');
    $vendorB = ownershipVendor('Owner B');

    ownershipService()->assign($product->id, $vendorA);

    expect(fn () => VendorProduct::create([
        'vendor_id' => $vendorB->id,
        'product_id' => $product->id,
        'status' => 'active',
    ]))->toThrow(QueryException::class);

    ownershipService()->assign($product->id, $vendorB);

    expect(VendorProduct::where('product_id', $product->id)->count())->toBe(1)
        ->and(ownershipService()->ownerOf($product->id)->id)->toBe($vendorB->id);
});

// 2. The Platform is a single, distinguishable system vendor.
it('keeps one idempotent Platform system vendor that cannot be suspended', function () {
    $platform = ownershipService()->platformVendor();

    expect($platform->isSystem())->toBeTrue()
        ->and($platform->type)->toBe(VendorType::SYSTEM)
        ->and($platform->slug)->toBe(ProductOwnershipService::PLATFORM_SLUG)
        ->and(ownershipService()->platformVendor()->id)->toBe($platform->id)
        ->and(Vendor::where('type', VendorType::SYSTEM->value)->count())->toBe(1)
        ->and(ownershipVendor('Regular')->isSystem())->toBeFalse();

    expect(fn () => app(VendorService::class)->suspend($platform))->toThrow(Exception::class);
});

// 3. A vendor operator cannot touch another vendor's (or the Platform's) product.
it('rejects direct console requests for products owned by another vendor', function () {
    $vendorA = ownershipVendor('Console A');
    $vendorB = ownershipVendor('Console B');
    $foreign = ownershipSimpleProduct();
    $platformProduct = ownershipSimpleProduct();
    ownershipService()->assign($foreign->id, $vendorB);
    ownershipService()->assign($platformProduct->id, ownershipService()->platformVendor());

    $this->actingAs(ownershipOperator($vendorA), 'admin');

    $this->get(route('admin.catalog.products.edit', $foreign->id))->assertForbidden();
    $this->get(route('admin.catalog.products.edit', $platformProduct->id))->assertForbidden();
    $this->putJson(route('admin.catalog.products.update', $foreign->id), ['sku' => 'hijacked'])->assertForbidden();
    $this->deleteJson(route('admin.catalog.products.delete', $foreign->id))->assertForbidden();
    $this->postJson(route('admin.catalog.products.mass_delete'), ['indices' => [$foreign->id]])->assertForbidden();
    $this->postJson(route('admin.catalog.products.copy', $foreign->id))->assertForbidden();
    $this->get(route('admin.catalog.categories.index'))->assertForbidden();

    expect(Product::find($foreign->id))->not->toBeNull()
        ->and(ownershipService()->ownerOf($foreign->id)->id)->toBe($vendorB->id);
});

// 4. A vendor operator cannot assign ownership to another vendor.
it('ignores a forged owner on create and refuses owner changes from a vendor operator', function () {
    $vendorA = ownershipVendor('Assign A');
    $vendorB = ownershipVendor('Assign B');
    $this->actingAs(ownershipOperator($vendorA), 'admin');

    $sku = 'forged-owner-'.str()->lower(str()->random(8));

    $this->postJson(route('admin.catalog.products.store'), [
        'type' => 'simple',
        'attribute_family_id' => 1,
        'sku' => $sku,
        'marketplace_owner_vendor_id' => $vendorB->id,
    ])->assertOk();

    $created = Product::where('sku', $sku)->firstOrFail();

    expect(ownershipService()->ownerOf($created->id)->id)->toBe($vendorA->id);

    $this->putJson(route('marketplace.admin.products.ownership.update', $created->id), [
        'owner_vendor_id' => $vendorB->id,
        'listing_status' => 'active',
    ])->assertForbidden();

    $this->postJson(route('admin.catalog.products.store'), [
        'type' => 'bundle',
        'attribute_family_id' => 1,
        'sku' => 'vendor-bundle-'.str()->lower(str()->random(8)),
    ])->assertForbidden();

    expect(ownershipService()->ownerOf($created->id)->id)->toBe($vendorA->id);
});

// 5. Configurable parent and variants always share one owner.
it('keeps configurable variants with their parent owner and rejects foreign variants', function () {
    $vendorA = ownershipVendor('Family A');
    $vendorB = ownershipVendor('Family B');
    $parent = (new ProductFaker)->getConfigurableProductFactory()->create()->fresh();
    $variantIds = $parent->variants()->pluck('id')->all();
    expect($variantIds)->not->toBeEmpty();

    ownershipService()->assign($parent->id, $vendorA);

    foreach ($variantIds as $variantId) {
        expect(ownershipService()->ownerOf($variantId)->id)->toBe($vendorA->id);
    }

    expect(fn () => ownershipService()->assign($variantIds[0], $vendorB))
        ->toThrow(ProductOwnershipException::class);

    $foreign = ownershipSimpleProduct();
    ownershipService()->assign($foreign->id, $vendorB);

    expect(fn () => ownershipService()->assertVariantsBelongToParent($parent->id, [$foreign->id]))
        ->toThrow(ProductOwnershipException::class);

    $this->actingAs(ownershipOperator($vendorA), 'admin');

    $this->putJson(route('admin.catalog.products.update', $parent->id), [
        'variants' => [$foreign->id => ['sku' => 'stolen', 'price' => 1]],
    ])->assertForbidden();

    ownershipService()->assign($parent->id, $vendorB);

    foreach ($variantIds as $variantId) {
        expect(ownershipService()->ownerOf($variantId)->id)->toBe($vendorB->id);
    }
});

// 6. Cart pricing uses Bagisto's price, never the legacy offer price.
it('prices marketplace cart lines from Bagisto and snapshots the owner', function () {
    $vendor = ownershipVendor('Pricing Vendor');
    $product = ownershipSimpleProduct();
    $ownership = ownershipService()->assign($product->id, $vendor, 'active');
    $ownership->update(['price' => '1.0000', 'quantity' => 999]);

    $this->actingAs(ownershipCompanyCustomer(), 'customer');

    $cart = app(MarketplaceCartService::class)->addToCart($product->id, 2);
    $item = $cart->items()->where('product_id', $product->id)->firstOrFail();
    $bagistoPrice = (float) $product->getTypeInstance()->getFinalPrice();

    expect($bagistoPrice)->toBeGreaterThan(1.0)
        ->and((float) $item->base_price)->toBe($bagistoPrice)
        ->and((float) $item->additional['marketplace']['vendor_price'])->toBe($bagistoPrice)
        ->and((int) $item->additional['marketplace']['vendor_id'])->toBe($vendor->id)
        ->and((int) $item->additional['marketplace']['vendor_product_id'])->toBe($ownership->id);

    app(VendorService::class)->suspend($vendor->fresh());

    expect(fn () => app(MarketplaceCartService::class)->addToCart($product->id, 1))
        ->toThrow(VendorOfferValidationException::class);
});

// 7. Stock is Bagisto inventory only: one decrement, legacy counter untouched.
it('decrements Bagisto inventory once and never the legacy marketplace quantity', function () {
    $vendor = ownershipVendor('Stock Vendor');
    $product = ownershipSimpleProduct();
    $ownership = ownershipService()->assign($product->id, $vendor, 'active');
    $ownership->update(['quantity' => 50]);
    $stockBefore = (int) DB::table('product_inventories')->where('product_id', $product->id)->sum('qty');
    $customer = ownershipCompanyCustomer();

    $order = Order::create([
        'increment_id' => 'OWN-'.str()->upper(str()->random(10)),
        'status' => Order::STATUS_PENDING,
        'is_guest' => false,
        'customer_id' => $customer->id,
        'customer_type' => $customer::class,
        'customer_email' => $customer->email,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'channel_id' => 1,
        'channel_type' => Webkul\Core\Models\Channel::class,
        'channel_name' => 'Default',
        'base_currency_code' => 'EGP',
        'channel_currency_code' => 'EGP',
        'order_currency_code' => 'EGP',
        'total_item_count' => 1,
        'total_qty_ordered' => 3,
    ]);

    $orderItem = OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_type' => Product::class,
        'sku' => $product->sku,
        'type' => 'simple',
        'name' => 'Stock item',
        'qty_ordered' => 3,
        'price' => 10,
        'base_price' => 10,
        'total' => 30,
        'base_total' => 30,
        'additional' => ['marketplace' => ownershipService()->snapshot($ownership, 10)],
    ]);

    app(OrderItemRepository::class)->manageInventory($orderItem);

    expect((int) DB::table('product_ordered_inventories')->where('product_id', $product->id)->sum('qty'))->toBe(3)
        ->and((int) DB::table('product_inventories')->where('product_id', $product->id)->sum('qty'))->toBe($stockBefore)
        ->and((int) $ownership->fresh()->quantity)->toBe(50);

    $listeners = collect(Event::getRawListeners())
        ->only(['checkout.order.save.after', 'sales.order.cancel.after'])
        ->flatten()
        ->map(fn ($listener) => is_string($listener) ? $listener : (is_array($listener) ? implode('@', array_map(fn ($part) => is_object($part) ? $part::class : $part, $listener)) : 'closure'))
        ->implode(' ');

    expect($listeners)->not->toContain('RevalidateVendorOfferQuantity');
});

// 8. Historical order snapshots stay readable after ownership changes.
it('renders offer-era and ownership-era order snapshots from the order item, not live ownership', function () {
    $vendor = ownershipVendor('Historical Vendor');
    $product = ownershipSimpleProduct();
    $ownership = ownershipService()->assign($product->id, $vendor);

    $legacyItem = new OrderItem([
        'base_price' => 10,
        'additional' => ['marketplace' => [
            'vendor_id' => $vendor->id,
            'vendor_product_id' => $ownership->id,
            'vendor_name' => 'Offer Era Vendor',
            'vendor_sku' => 'OFFER-SKU-1',
            'vendor_price' => '4321.0000',
        ]],
    ]);

    ownershipService()->assign($product->id, ownershipService()->platformVendor());
    $vendor->update(['name' => 'Renamed Vendor']);

    $html = view('marketplace::admin.order-items.marketplace-info', ['item' => $legacyItem])->render();

    expect($html)->toContain('Offer Era Vendor')
        ->and($html)->toContain('OFFER-SKU-1')
        ->and($html)->toContain('#'.$ownership->id)
        ->and($html)->toContain(core()->formatBasePrice(4321))
        ->and($html)->not->toContain('Renamed Vendor');

    $platformItem = new OrderItem([
        'base_price' => 10,
        'additional' => ['marketplace' => ownershipService()->snapshot(ownershipService()->ownershipFor($product->id), 10)],
    ]);

    expect(view('marketplace::admin.order-items.marketplace-info', ['item' => $platformItem])->render())
        ->toContain(trans('marketplace::app.admin.ownership.platform'));
});
