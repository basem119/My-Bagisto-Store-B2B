<?php

namespace Webkul\Marketplace\Services;

use Illuminate\Support\Facades\DB;
use Webkul\Marketplace\Exceptions\VendorMembershipException;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Models\VendorAdmin;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

/**
 * Links Bagisto admin accounts to a regular vendor so they can manage that
 * vendor's products in Bagisto's own product console. Bagisto's admin
 * authentication is unchanged: the account logs in at /admin as usual and
 * is restricted by the "Marketplace Vendor" role (Bouncer) plus the
 * ownership middleware (ScopeVendorOperatorProductConsole).
 */
class VendorOperatorService
{
    public const ROLE_NAME = 'Marketplace Vendor';

    /**
     * Bagisto ACL keys a vendor operator needs for the product form: the
     * product routes, the category tree/search and attribute options used
     * inside it, and the Marketplace ownership/listing panel.
     */
    public const ROLE_PERMISSIONS = [
        'catalog',
        'catalog.products',
        'catalog.products.create',
        'catalog.products.copy',
        'catalog.products.edit',
        'catalog.products.delete',
        'catalog.categories',
        'catalog.attributes',
        'marketplace.vendor_products.update',
    ];

    public function vendorRole(): Role
    {
        $role = Role::query()->firstOrCreate(
            ['name' => self::ROLE_NAME],
            [
                'description' => 'Vendor operators: manage only their own vendor\'s products in the product console.',
                'permission_type' => 'custom',
                'permissions' => self::ROLE_PERMISSIONS,
            ]
        );

        if (array_diff(self::ROLE_PERMISSIONS, $role->permissions ?? []) !== []) {
            $role->update(['permissions' => array_values(array_unique(array_merge($role->permissions ?? [], self::ROLE_PERMISSIONS)))]);
        }

        return $role;
    }

    public function link(Vendor $vendor, Admin $admin, ?int $actingAdminId = null): VendorAdmin
    {
        if ($vendor->isSystem()) {
            throw new VendorMembershipException('Platform products are managed by platform administrators; the Platform vendor has no operators.');
        }

        if ($actingAdminId !== null && $admin->id === $actingAdminId) {
            throw new VendorMembershipException('You cannot turn your own account into a vendor operator.');
        }

        if ($admin->role?->permission_type === 'all') {
            throw new VendorMembershipException('A full-access administrator cannot be linked to a vendor. Create a separate admin account for the vendor.');
        }

        $existing = VendorAdmin::query()->where('admin_id', $admin->id)->first();

        if ($existing) {
            throw new VendorMembershipException(
                (int) $existing->vendor_id === (int) $vendor->id
                    ? 'This account is already linked to this vendor.'
                    : 'This account is already linked to another vendor.'
            );
        }

        return DB::transaction(function () use ($vendor, $admin) {
            $admin->update(['role_id' => $this->vendorRole()->id]);

            return VendorAdmin::query()->create([
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
            ]);
        });
    }

    /**
     * Unlinking also disables the account: with the link gone, the
     * "Marketplace Vendor" role alone would let it see every product.
     */
    public function unlink(Vendor $vendor, Admin $admin): void
    {
        DB::transaction(function () use ($vendor, $admin) {
            $deleted = VendorAdmin::query()
                ->where('vendor_id', $vendor->id)
                ->where('admin_id', $admin->id)
                ->delete();

            if (! $deleted) {
                throw new VendorMembershipException('This account is not linked to this vendor.');
            }

            $admin->update(['status' => 0]);
        });
    }
}
