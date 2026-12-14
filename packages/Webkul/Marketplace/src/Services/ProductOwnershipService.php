<?php

namespace Webkul\Marketplace\Services;

use Illuminate\Support\Facades\DB;
use Webkul\Marketplace\Enums\VendorProductStatus;
use Webkul\Marketplace\Enums\VendorStatus;
use Webkul\Marketplace\Enums\VendorType;
use Webkul\Marketplace\Events\VendorProductAttached;
use Webkul\Marketplace\Exceptions\ProductOwnershipException;
use Webkul\Marketplace\Exceptions\VendorOfferValidationException;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Models\VendorAdmin;
use Webkul\Marketplace\Models\VendorProduct;

/**
 * The single place that reads and writes product ownership.
 *
 * Invariants (backed by the unique `product_id` index):
 *  - a product has at most one ownership row, hence at most one owner;
 *  - a configurable parent and all of its variants share one owner and one
 *    listing status (variants are never assigned on their own);
 *  - a regular vendor may only own product types it can actually manage
 *    through the product console (see SUPPORTED_REGULAR_VENDOR_TYPES).
 */
class ProductOwnershipService
{
    public const PLATFORM_SLUG = 'platform';

    /**
     * Product types a regular vendor can own. Grouped/bundle/booking products
     * compose other catalog products or platform resources, so they stay
     * Platform-only.
     */
    public const SUPPORTED_REGULAR_VENDOR_TYPES = ['simple', 'configurable', 'virtual', 'downloadable'];

    protected ?Vendor $platformVendor = null;

    protected array $operatorVendors = [];

    /**
     * The one Platform vendor. Idempotent: created only if missing (the
     * migration normally creates it), never duplicated.
     */
    public function platformVendor(): Vendor
    {
        if ($this->platformVendor) {
            return $this->platformVendor;
        }

        $vendor = Vendor::query()->where('slug', self::PLATFORM_SLUG)->first();

        if ($vendor && ! $vendor->isSystem()) {
            throw new ProductOwnershipException('The reserved Platform slug is used by a regular vendor.');
        }

        $vendor ??= Vendor::query()->create([
            'name' => 'Platform',
            'slug' => self::PLATFORM_SLUG,
            'type' => VendorType::SYSTEM->value,
            'email' => config('mail.from.address') ?: 'platform@marketplace.invalid',
            'status' => VendorStatus::ACTIVE->value,
            'description' => 'Centrally managed Bagisto products.',
            'commission_rate' => 100,
            'approved_at' => now(),
        ]);

        return $this->platformVendor = $vendor;
    }

    /**
     * The ownership row of a product. A variant without its own row falls
     * back to its configurable parent's row.
     */
    public function ownershipFor(int $productId): ?VendorProduct
    {
        $ownership = VendorProduct::query()->with('vendor')->where('product_id', $productId)->first();

        if ($ownership) {
            return $ownership;
        }

        $parentId = DB::table('products')->where('id', $productId)->value('parent_id');

        return $parentId
            ? VendorProduct::query()->with('vendor')->where('product_id', $parentId)->first()
            : null;
    }

    public function ownerOf(int $productId): ?Vendor
    {
        return $this->ownershipFor($productId)?->vendor;
    }

    public function isOwnedBy(int $productId, Vendor $vendor): bool
    {
        return (int) $this->ownershipFor($productId)?->vendor_id === (int) $vendor->id;
    }

    /**
     * Assign a top-level product (and, for a configurable, all of its
     * variants) to one owner. Re-assigning replaces the previous owner; the
     * unique index guarantees there is never a second one.
     */
    public function assign(int $productId, Vendor $vendor, ?string $status = null): VendorProduct
    {
        $product = DB::table('products')->where('id', $productId)->first(['id', 'type', 'parent_id']);

        if (! $product) {
            throw new ProductOwnershipException("Product #{$productId} does not exist.");
        }

        if ($product->parent_id) {
            throw new ProductOwnershipException('A variant always belongs to the owner of its configurable product; change the parent product instead.');
        }

        if (! $vendor->isSystem()) {
            if (in_array($vendor->status, [VendorStatus::REJECTED], true)) {
                throw new ProductOwnershipException('Products cannot be assigned to a rejected vendor.');
            }

            if (! in_array($product->type, self::SUPPORTED_REGULAR_VENDOR_TYPES, true)) {
                throw new ProductOwnershipException("A regular vendor cannot own a {$product->type} product; only the Platform can.");
            }
        }

        if ($status !== null && ! VendorProductStatus::tryFrom($status)) {
            throw new ProductOwnershipException("Invalid listing status [{$status}].");
        }

        return DB::transaction(function () use ($productId, $vendor, $status) {
            $current = VendorProduct::query()->where('product_id', $productId)->lockForUpdate()->first();
            $changedOwner = ! $current || (int) $current->vendor_id !== (int) $vendor->id;

            $ownership = VendorProduct::query()->updateOrCreate(
                ['product_id' => $productId],
                [
                    'vendor_id' => $vendor->id,
                    'status' => $status ?? $current?->status?->value ?? VendorProductStatus::ACTIVE->value,
                ]
            );

            $this->syncVariants($ownership);

            if ($changedOwner) {
                event(new VendorProductAttached($ownership));
            }

            return $ownership->load('vendor');
        });
    }

    /**
     * Change the Marketplace listing status of a product family.
     */
    public function setListingStatus(int $productId, string $status): VendorProduct
    {
        if (! VendorProductStatus::tryFrom($status)) {
            throw new ProductOwnershipException("Invalid listing status [{$status}].");
        }

        $ownership = VendorProduct::query()->where('product_id', $productId)->firstOrFail();

        if (DB::table('products')->where('id', $productId)->value('parent_id')) {
            throw new ProductOwnershipException('A variant is listed together with its configurable product; change the parent product instead.');
        }

        return DB::transaction(function () use ($ownership, $status) {
            $ownership->update(['status' => $status]);

            $this->syncVariants($ownership);

            return $ownership->refresh()->load('vendor');
        });
    }

    /**
     * Bring every variant of the product's family in line with the parent's
     * owner and listing status (variants created after the parent — e.g. in
     * Bagisto's configurable variant editor — inherit ownership here).
     */
    public function syncFamily(int $productId): void
    {
        $rootId = DB::table('products')->where('id', $productId)->value('parent_id') ?: $productId;

        $ownership = VendorProduct::query()->where('product_id', $rootId)->first();

        if ($ownership) {
            DB::transaction(fn () => $this->syncVariants($ownership));
        }
    }

    protected function syncVariants(VendorProduct $parentOwnership): void
    {
        $variantIds = DB::table('products')->where('parent_id', $parentOwnership->product_id)->pluck('id');

        foreach ($variantIds as $variantId) {
            VendorProduct::query()->updateOrCreate(
                ['product_id' => $variantId],
                [
                    'vendor_id' => $parentOwnership->vendor_id,
                    'status' => $parentOwnership->status->value,
                ]
            );
        }
    }

    /**
     * Rejects any variant id that is not a child of the given configurable
     * product. Bagisto's configurable update would otherwise update whatever
     * product id is submitted as a variant key — including another owner's.
     */
    public function assertVariantsBelongToParent(int $parentId, array $variantIds): void
    {
        $ids = collect($variantIds)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return;
        }

        $children = DB::table('products')->where('parent_id', $parentId)->whereIn('id', $ids)->count();

        if ($children !== $ids->count()) {
            throw new ProductOwnershipException('A configurable product can only update its own variants.');
        }
    }

    /**
     * The vendor a Bagisto admin account operates for, or null for a
     * platform administrator.
     */
    public function operatorVendorFor($admin): ?Vendor
    {
        if (! $admin) {
            return null;
        }

        if (! array_key_exists($admin->id, $this->operatorVendors)) {
            $this->operatorVendors[$admin->id] = VendorAdmin::query()
                ->with('vendor')
                ->where('admin_id', $admin->id)
                ->first()
                ?->vendor;
        }

        return $this->operatorVendors[$admin->id];
    }

    public function forgetOperatorCache(): void
    {
        $this->operatorVendors = [];
    }

    /**
     * Ownership row of a product that should be sold as a Marketplace item
     * right now: listed, and owned by the Platform or an active vendor.
     */
    public function sellableOwnership(int $productId): ?VendorProduct
    {
        $ownership = $this->ownershipFor($productId);

        if (! $ownership || ! $ownership->vendor || ! $ownership->isListed() || ! $ownership->vendor->canSell()) {
            return null;
        }

        return $ownership;
    }

    /**
     * Cart guard for every cart path (Bagisto's product page or the
     * Marketplace endpoint). A product owned by a regular vendor can only be
     * bought while that vendor is active and the product is listed.
     * Platform-owned and unowned products keep Bagisto's normal behaviour.
     */
    public function assertPurchasable(int $productId): void
    {
        $ownership = $this->ownershipFor($productId);

        if (! $ownership || ! $ownership->vendor || $ownership->vendor->isSystem()) {
            return;
        }

        if (! $ownership->vendor->isActive()) {
            throw new VendorOfferValidationException('This vendor is not currently active.');
        }

        if (! $ownership->isListed()) {
            throw new VendorOfferValidationException('This product is not currently available in the marketplace.');
        }
    }

    public function isPurchasable(int $productId): bool
    {
        try {
            $this->assertPurchasable($productId);

            return true;
        } catch (VendorOfferValidationException) {
            return false;
        }
    }

    /**
     * The `additional.marketplace` snapshot stored on cart and order items.
     * Keys are unchanged from the previous offer model so existing orders,
     * financial snapshots and vendor order views keep working:
     * `vendor_product_id` now identifies the ownership row and
     * `vendor_price` records the Bagisto base price paid.
     */
    public function snapshot(VendorProduct $ownership, float|string $basePrice): array
    {
        return [
            'vendor_product_id' => $ownership->id,
            'vendor_id' => $ownership->vendor_id,
            'vendor_name' => $ownership->vendor?->name,
            'vendor_type' => $ownership->vendor?->type?->value,
            'vendor_sku' => null,
            'vendor_price' => (float) $basePrice,
        ];
    }
}
