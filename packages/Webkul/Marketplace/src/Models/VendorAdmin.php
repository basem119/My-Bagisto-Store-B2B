<?php

namespace Webkul\Marketplace\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\User\Models\Admin;

/**
 * A Bagisto admin account acting as a vendor operator: it manages the
 * vendor's products in Bagisto's own product console, scoped to that vendor
 * by ScopeVendorOperatorProductConsole.
 */
class VendorAdmin extends Model
{
    protected $table = 'marketplace_vendor_admins';

    protected $fillable = [
        'vendor_id',
        'admin_id',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
