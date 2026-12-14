<?php

namespace Webkul\Marketplace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Marketplace\Contracts\VendorProduct as VendorProductContract;
use Webkul\Marketplace\Enums\VendorProductStatus;
use Webkul\Product\Models\Product;

/**
 * The authoritative ownership record: exactly one row per Marketplace
 * product (unique `product_id`), pointing at its single owner — the
 * Platform vendor or one regular vendor. `status` is the Marketplace
 * listing status of that product.
 *
 * Legacy columns: `price`, `quantity` and `vendor_sku` belonged to the old
 * multi-vendor "offer" model. They are kept for backward compatibility with
 * historical data but are NOT read by pricing, stock or cart logic anymore:
 * Bagisto's product price and Bagisto's product inventory are authoritative.
 */
class VendorProduct extends Model implements VendorProductContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'marketplace_vendor_products';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'vendor_id',
        'product_id',
        'vendor_sku',
        'price',
        'quantity',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'status' => VendorProductStatus::class,
        'price' => 'decimal:4',
        'quantity' => 'integer',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function isListed(): bool
    {
        return $this->status === VendorProductStatus::ACTIVE;
    }
}
