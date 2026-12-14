<?php

namespace Webkul\Marketplace\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Marketplace\Exceptions\ProductOwnershipException;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Services\ProductOwnershipService;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Target of the "Marketplace ownership" panel on Bagisto's product edit
 * page. Platform administrators may change the owner and the listing
 * status; a vendor operator may only change the listing status of its own
 * product (the middleware has already verified ownership of `{id}`).
 */
class ProductOwnershipController extends Controller
{
    public function __construct(
        protected ProductOwnershipService $ownershipService,
        protected ProductRepository $productRepository,
    ) {}

    public function update(Request $request, int $id)
    {
        $product = $this->productRepository->findOrFail($id);

        $data = $request->validate([
            'owner_vendor_id' => ['nullable', 'integer', 'exists:marketplace_vendors,id'],
            'listing_status' => ['required', Rule::in(['draft', 'active', 'inactive'])],
        ]);

        $operatorVendor = $this->ownershipService->operatorVendorFor(auth()->guard('admin')->user());

        try {
            if ($operatorVendor) {
                if (! empty($data['owner_vendor_id']) && (int) $data['owner_vendor_id'] !== (int) $operatorVendor->id) {
                    abort(403, 'Vendor accounts cannot change product ownership.');
                }

                $this->ownershipService->setListingStatus($product->id, $data['listing_status']);
            } elseif (! empty($data['owner_vendor_id'])) {
                $this->ownershipService->assign($product->id, Vendor::query()->findOrFail($data['owner_vendor_id']), $data['listing_status']);
            } elseif ($this->ownershipService->ownershipFor($product->id)) {
                $this->ownershipService->setListingStatus($product->id, $data['listing_status']);
            } else {
                throw new ProductOwnershipException(trans('marketplace::app.admin.ownership.owner-required'));
            }
        } catch (ProductOwnershipException $e) {
            return redirect()->route('admin.catalog.products.edit', $product->id)->with('error', $e->getMessage());
        }

        return redirect()->route('admin.catalog.products.edit', $product->id)
            ->with('success', trans('marketplace::app.admin.ownership.updated'));
    }
}
