<?php

namespace Webkul\Marketplace\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only audit of `marketplace_vendor_products` against the
 * single-owner model. Uses the query builder only (no Eloquent models), so
 * the ownership migration can rely on it regardless of later model changes.
 *
 * Classification rules (a "family" is a top-level product plus its
 * configurable variants, which must all share one owner):
 *
 *   - A product with more than one ownership row is a DUPLICATE. Nothing is
 *     chosen automatically; the unique constraint cannot be applied until a
 *     person resolves it.
 *   - A family with no ownership rows at all was created and managed
 *     centrally (before this change only platform admins could create
 *     Bagisto products), so it is classified as Platform-owned, with a
 *     `draft` Marketplace listing so the storefront exposure does not change.
 *   - A family whose rows all point to exactly one regular vendor keeps that
 *     vendor. Missing rows (typically the configurable parent, which the old
 *     offer flow rejected) are created for the same vendor only when every
 *     variant already belongs to that vendor.
 *   - Anything else (several vendors in one family, or a configurable with
 *     only some variants offered) is MANUAL: left untouched and reported.
 */
class ProductOwnershipAudit
{
    /**
     * @return array{
     *     duplicates: Collection, orphans: Collection, unowned_count: int,
     *     assignments: array<int, array{product_id: int, vendor_id: int, status: string, action: string}>,
     *     manual: array<int, array{product_id: int, reason: string}>
     * }
     */
    public function run(?int $platformVendorId): array
    {
        $duplicates = DB::table('marketplace_vendor_products')
            ->select('product_id', DB::raw('COUNT(*) as owner_count'), DB::raw('GROUP_CONCAT(vendor_id ORDER BY vendor_id) as vendor_ids'))
            ->groupBy('product_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $orphans = DB::table('marketplace_vendor_products as vp')
            ->leftJoin('marketplace_vendors as v', 'v.id', '=', 'vp.vendor_id')
            ->leftJoin('products as p', 'p.id', '=', 'vp.product_id')
            ->where(fn ($query) => $query->whereNull('v.id')->orWhereNull('p.id'))
            ->select('vp.id', 'vp.vendor_id', 'vp.product_id')
            ->get();

        $unownedCount = DB::table('products as p')
            ->leftJoin('marketplace_vendor_products as vp', 'vp.product_id', '=', 'p.id')
            ->whereNull('vp.id')
            ->count();

        [$assignments, $manual] = $this->classify($platformVendorId, $duplicates->pluck('product_id')->map(fn ($id) => (int) $id)->all());

        return [
            'duplicates' => $duplicates,
            'orphans' => $orphans,
            'unowned_count' => $unownedCount,
            'assignments' => $assignments,
            'manual' => $manual,
        ];
    }

    protected function classify(?int $platformVendorId, array $duplicateProductIds): array
    {
        $assignments = [];
        $manual = [];

        $regularVendorIds = DB::table('marketplace_vendors')
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('marketplace_vendors', 'type'), fn ($query) => $query->where('type', '!=', 'system'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $rows = DB::table('marketplace_vendor_products')
            ->select('product_id', 'vendor_id', 'status')
            ->get()
            ->groupBy('product_id');

        $children = DB::table('products')
            ->whereNotNull('parent_id')
            ->select('id', 'parent_id')
            ->get()
            ->groupBy('parent_id');

        DB::table('products')
            ->whereNull('parent_id')
            ->select('id')
            ->orderBy('id')
            ->chunk(500, function ($roots) use (&$assignments, &$manual, $rows, $children, $platformVendorId, $duplicateProductIds, $regularVendorIds) {
                foreach ($roots as $root) {
                    $rootId = (int) $root->id;
                    $memberIds = array_merge([$rootId], ($children->get($rootId) ?? collect())->pluck('id')->map(fn ($id) => (int) $id)->all());
                    $variantIds = array_slice($memberIds, 1);

                    if (array_intersect($memberIds, $duplicateProductIds)) {
                        $manual[] = ['product_id' => $rootId, 'reason' => 'Duplicate ownership: a product in this family belongs to more than one vendor.'];

                        continue;
                    }

                    $familyRows = collect($memberIds)->mapWithKeys(fn ($id) => [$id => $rows->get($id)?->first()])->filter();
                    $vendorIds = $familyRows->pluck('vendor_id')->map(fn ($id) => (int) $id)->unique()->values();

                    if ($vendorIds->isEmpty()) {
                        if ($platformVendorId === null) {
                            continue;
                        }

                        foreach ($memberIds as $memberId) {
                            $assignments[] = ['product_id' => $memberId, 'vendor_id' => $platformVendorId, 'status' => 'draft', 'action' => 'assigned_platform'];
                        }

                        continue;
                    }

                    if ($vendorIds->count() > 1) {
                        $manual[] = ['product_id' => $rootId, 'reason' => 'Configurable family split across vendors #'.$vendorIds->implode(', #').'.'];

                        continue;
                    }

                    $vendorId = $vendorIds->first();

                    if ($vendorId === $platformVendorId || ! in_array($vendorId, $regularVendorIds, true)) {
                        // Already Platform-owned (re-run) or owned by a vendor the audit cannot classify.
                        $missing = array_diff($memberIds, $familyRows->keys()->all());

                        if ($vendorId === $platformVendorId) {
                            foreach ($missing as $memberId) {
                                $assignments[] = ['product_id' => $memberId, 'vendor_id' => $vendorId, 'status' => 'draft', 'action' => 'assigned_platform'];
                            }
                        }

                        continue;
                    }

                    $missing = array_values(array_diff($memberIds, $familyRows->keys()->all()));

                    if ($missing === []) {
                        continue;
                    }

                    $everyVariantOwned = $variantIds !== [] && array_diff($variantIds, $familyRows->keys()->all()) === [];

                    if (! $everyVariantOwned) {
                        $manual[] = ['product_id' => $rootId, 'reason' => "Only some products of this family belong to vendor #{$vendorId}; assigning the rest would be a guess."];

                        continue;
                    }

                    $listedVariant = $familyRows->first(fn ($row) => $row->status === 'active');

                    foreach ($missing as $memberId) {
                        $assignments[] = [
                            'product_id' => $memberId,
                            'vendor_id' => $vendorId,
                            'status' => $listedVariant ? 'active' : 'draft',
                            'action' => 'assigned_vendor',
                        ];
                    }
                }
            });

        return [$assignments, $manual];
    }
}
