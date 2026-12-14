<?php

namespace Webkul\Marketplace\Listeners;

use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Services\ProductOwnershipService;

/**
 * Hooks into Bagisto's own admin ProductDataGrid through its datagrid events
 * (the grid class is not replaced):
 *
 *  - `datagrid.product_data_grid.columns.prepare.after`: adds a filterable
 *    "Owner" column (Platform / each vendor) for platform administrators;
 *  - `datagrid.product_data_grid.query_builder.prepare.after`: joins the
 *    ownership relation and, for a vendor operator, restricts every listing
 *    and export to that vendor's products.
 */
class ScopeProductDataGrid
{
    public function __construct(
        protected ProductOwnershipService $ownershipService,
    ) {}

    public function addOwnerColumn($datagrid): void
    {
        if ($this->operatorVendor()) {
            return;
        }

        $datagrid->addColumn([
            'index' => 'marketplace_owner_id',
            'label' => trans('marketplace::app.admin.ownership.owner'),
            'type' => 'string',
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => Vendor::query()
                ->orderByDesc('type')
                ->orderBy('name')
                ->get()
                ->map(fn (Vendor $vendor) => [
                    'label' => $vendor->isSystem()
                        ? trans('marketplace::app.admin.ownership.platform-option', ['name' => $vendor->name])
                        : $vendor->name,
                    'value' => $vendor->id,
                ])
                ->values()
                ->all(),
            'sortable' => false,
        ]);
    }

    public function scopeQuery($datagrid): void
    {
        $queryBuilder = $datagrid->getQueryBuilder();

        $queryBuilder
            ->leftJoin('marketplace_vendor_products as mkt_owner', 'mkt_owner.product_id', '=', 'product_flat.product_id')
            ->leftJoin('marketplace_vendors as mkt_owner_vendor', 'mkt_owner_vendor.id', '=', 'mkt_owner.vendor_id')
            ->addSelect('mkt_owner.vendor_id as marketplace_owner_id', 'mkt_owner_vendor.name as marketplace_owner_name');

        $datagrid->addFilter('marketplace_owner_id', 'mkt_owner.vendor_id');

        if ($vendor = $this->operatorVendor()) {
            $queryBuilder->where('mkt_owner.vendor_id', $vendor->id);
        }
    }

    protected function operatorVendor(): ?Vendor
    {
        return $this->ownershipService->operatorVendorFor(auth()->guard('admin')->user());
    }
}
