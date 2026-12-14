<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the vendor type (`system` | `regular`) and creates the single
 * Platform vendor. Idempotent: re-running never creates a second Platform
 * vendor, and an existing regular vendor that already uses the reserved
 * slug aborts the migration instead of being silently converted.
 */
return new class extends Migration
{
    public const PLATFORM_SLUG = 'platform';

    public function up(): void
    {
        if (! Schema::hasColumn('marketplace_vendors', 'type')) {
            Schema::table('marketplace_vendors', function (Blueprint $table) {
                $table->string('type', 20)->default('regular')->after('slug');

                $table->index('type');
            });
        }

        $existing = DB::table('marketplace_vendors')->where('slug', self::PLATFORM_SLUG)->first();

        if ($existing && $existing->type !== 'system') {
            throw new RuntimeException(
                'Vendor #'.$existing->id.' already uses the reserved slug "'.self::PLATFORM_SLUG.'". '
                .'Rename that vendor\'s slug, then re-run the migration. It was not converted automatically.'
            );
        }

        $otherSystem = DB::table('marketplace_vendors')
            ->where('type', 'system')
            ->where('slug', '!=', self::PLATFORM_SLUG)
            ->exists();

        if ($otherSystem) {
            throw new RuntimeException('A system vendor with a different slug already exists; only one Platform vendor is allowed.');
        }

        if (! $existing) {
            DB::table('marketplace_vendors')->insert([
                'name' => 'Platform',
                'slug' => self::PLATFORM_SLUG,
                'type' => 'system',
                'email' => config('mail.from.address') ?: 'platform@marketplace.invalid',
                'status' => 'active',
                'description' => 'Centrally managed Bagisto products.',
                // The Platform keeps 100% of what it sells; see MarketplaceOrderFinancializationService.
                'commission_rate' => 100,
                'approved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $platformId = DB::table('marketplace_vendors')
            ->where('slug', self::PLATFORM_SLUG)
            ->where('type', 'system')
            ->value('id');

        if ($platformId) {
            if (DB::table('marketplace_vendor_products')->where('vendor_id', $platformId)->exists()) {
                throw new RuntimeException(
                    'The Platform vendor still owns products. Roll back the ownership migration first (or reassign those products).'
                );
            }

            DB::table('marketplace_vendors')->where('id', $platformId)->delete();
        }

        if (Schema::hasColumn('marketplace_vendors', 'type')) {
            Schema::table('marketplace_vendors', function (Blueprint $table) {
                $table->dropIndex(['type']);
                $table->dropColumn('type');
            });
        }
    }
};
