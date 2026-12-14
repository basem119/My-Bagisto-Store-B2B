<?php

namespace Webkul\Marketplace\Http\Controllers\Vendor;

use Illuminate\View\View;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Models\VendorProduct;

/**
 * Read-only overview of the products this vendor owns, in the vendor
 * portal. Creating and editing products happens in Bagisto's full product
 * console (admin panel) with the vendor's linked console account; the
 * previous reduced "offer" form was removed.
 */
class ProductController extends Controller
{
    public function index(Vendor $vendor): View
    {
        $this->authorize('view', $vendor);

        return view('marketplace::vendor.products.index', [
            'vendor' => $vendor,
            'ownerships' => VendorProduct::query()
                ->with('product')
                ->where('vendor_id', $vendor->id)
                ->whereHas('product', fn ($product) => $product->whereNull('parent_id'))
                ->latest('updated_at')
                ->paginate(20),
            'operators' => $vendor->operators()->with('admin')->get(),
        ]);
    }
}
