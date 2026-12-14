<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Marketplace\Services\VendorOperatorService;

/**
 * Links a Bagisto admin account to exactly one regular vendor, making it a
 * "vendor operator": it uses Bagisto's own product console, scoped by
 * Marketplace to that vendor's products. Bagisto's `admins` table is not
 * modified.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_vendor_admins', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('vendor_id');
            $table->unsignedInteger('admin_id');
            $table->timestamps();

            $table->foreign('vendor_id')->references('id')->on('marketplace_vendors')->onDelete('cascade');
            $table->foreign('admin_id')->references('id')->on('admins')->onDelete('cascade');

            $table->unique('admin_id');
            $table->index('vendor_id');
        });

        // The restricted Bagisto role for vendor console accounts, so it can be chosen in Settings > Users.
        if (! DB::table('roles')->where('name', VendorOperatorService::ROLE_NAME)->exists()) {
            DB::table('roles')->insert([
                'name' => VendorOperatorService::ROLE_NAME,
                'description' => 'Vendor operators: manage only their own vendor\'s products in the product console.',
                'permission_type' => 'custom',
                'permissions' => json_encode(VendorOperatorService::ROLE_PERMISSIONS),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('name', VendorOperatorService::ROLE_NAME)->value('id');

        if ($roleId && ! DB::table('admins')->where('role_id', $roleId)->exists()) {
            DB::table('roles')->where('id', $roleId)->delete();
        }

        Schema::dropIfExists('marketplace_vendor_admins');
    }
};
