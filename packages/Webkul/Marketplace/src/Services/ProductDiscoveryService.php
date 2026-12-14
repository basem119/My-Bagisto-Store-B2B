<?php

namespace Webkul\Marketplace\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Webkul\Marketplace\Enums\VendorProductStatus;
use Webkul\Marketplace\Enums\VendorStatus;
use Webkul\Marketplace\Enums\VendorType;
use Webkul\Marketplace\Models\VendorProduct;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Read-only Marketplace discovery. One row per top-level Bagisto product
 * that has exactly one owner (guaranteed by the unique ownership index),
 * is listed, is enabled in Bagisto for the current channel/locale, and
 * whose owner can sell (the Platform, or an active regular vendor).
 *
 * There is no vendor-offer aggregation anymore: no MIN price, no vendor
 * count. Prices are rendered from Bagisto's own price types in the views.
 * Variants are never listed on their own; they are bought through their
 * configurable parent.
 */
class ProductDiscoveryService
{
    public function __construct(
        protected ProductRepository $productRepository,
    ) {}

    /**
     * `$filters` may contain `category_id`, `vendor_id`, `q` (name search).
     * Each row carries `product_id`, `name`, `url_key`, `type`, `vendor_id`,
     * `vendor_name`, `vendor_type` and the Bagisto `product` model.
     */
    public function paginateEligibleProducts(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->eligibleProductsQuery()
            ->select([
                'pf.product_id',
                'pf.name',
                'pf.url_key',
                'pf.type',
                'v.id as vendor_id',
                'v.name as vendor_name',
                'v.type as vendor_type',
            ]);

        if (! empty($filters['category_id'])) {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))
                ->from('product_categories as pc')
                ->whereColumn('pc.product_id', 'vp.product_id')
                ->where('pc.category_id', $filters['category_id']));
        }

        if (! empty($filters['vendor_id'])) {
            $query->where('vp.vendor_id', $filters['vendor_id']);
        }

        if (! empty($filters['q'])) {
            $query->where('pf.name', 'like', '%'.$filters['q'].'%');
        }

        $paginator = $query->orderBy('pf.name')->paginate($perPage);

        $products = $this->productRepository
            ->findWhereIn('id', $paginator->getCollection()->pluck('product_id')->all())
            ->keyBy('id');

        $paginator->getCollection()->transform(function ($row) use ($products) {
            $row->product = $products->get($row->product_id);

            return $row;
        });

        return $paginator;
    }

    /**
     * Resolves a product by its Bagisto `url_key`, only if it is currently
     * an eligible Marketplace product. Returns null otherwise (an unlisted
     * or unowned product never leaks through a guessed URL).
     */
    public function findEligibleProductByUrlKey(string $urlKey): ?Product
    {
        $productId = $this->eligibleProductsQuery()
            ->where('pf.url_key', $urlKey)
            ->value('pf.product_id');

        return $productId
            ? $this->productRepository->with(['images', 'categories'])->find($productId)
            : null;
    }

    /**
     * The ownership record (with vendor) shown on the product page.
     */
    public function ownershipFor(Product $product): ?VendorProduct
    {
        return VendorProduct::query()->with('vendor')->where('product_id', $product->id)->first();
    }

    protected function eligibleProductsQuery()
    {
        return DB::table('marketplace_vendor_products as vp')
            ->join('marketplace_vendors as v', 'v.id', '=', 'vp.vendor_id')
            ->join('product_flat as pf', function ($join) {
                $join->on('pf.product_id', '=', 'vp.product_id')
                    ->where('pf.channel', core()->getRequestedChannelCode())
                    ->where('pf.locale', core()->getRequestedLocaleCode());
            })
            // product_flat.parent_id is not reliably set for variants: use products.parent_id.
            ->join('products as p', 'p.id', '=', 'vp.product_id')
            ->whereNull('p.parent_id')
            ->where('pf.status', 1)
            ->where('vp.status', VendorProductStatus::ACTIVE->value)
            ->where(fn ($query) => $query
                ->where('v.type', VendorType::SYSTEM->value)
                ->orWhere('v.status', VendorStatus::ACTIVE->value));
    }
}
