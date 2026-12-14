<?php

namespace Webkul\Marketplace\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Models\VendorProduct;

/**
 * Ownership overview across all owners. Products themselves are created and
 * edited in Bagisto's product console (each row links there); ownership is
 * changed from the panel on the product edit page.
 */
class VendorProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = VendorProduct::query()
            ->with(['vendor', 'product'])
            ->whereHas('product', fn ($product) => $product->whereNull('parent_id'))
            ->latest('updated_at');

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->query('vendor_id'));
        }

        return view('marketplace::admin.vendor-products.index', [
            'ownerships' => $query->paginate(20)->withQueryString(),
            'vendors' => Vendor::query()->orderByDesc('type')->orderBy('name')->get(),
            'manualReview' => \Illuminate\Support\Facades\Schema::hasTable('marketplace_ownership_audit_log')
                ? \Illuminate\Support\Facades\DB::table('marketplace_ownership_audit_log')
                    ->where('action', 'manual_review')
                    ->whereNotExists(fn ($sub) => $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('marketplace_vendor_products as vp')
                        ->whereColumn('vp.product_id', 'marketplace_ownership_audit_log.product_id'))
                    ->get()
                : collect(),
        ]);
    }
}
