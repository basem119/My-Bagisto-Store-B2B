<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Marketplace\Services\ProductOwnershipAudit;

/**
 * Turns `marketplace_vendor_products` into the authoritative single-owner
 * relation: unique `product_id`, non-null `vendor_id`.
 *
 * Safety:
 *  - Duplicate or orphaned ownership rows abort the migration with a
 *    report. Nothing is overwritten or deleted to make the constraint fit;
 *    run `php artisan marketplace:ownership-audit` and resolve them first.
 *  - Unambiguous families are classified (see ProductOwnershipAudit);
 *    ambiguous ones are left untouched and logged as `manual_review`.
 *  - Every row this migration creates is logged in
 *    `marketplace_ownership_audit_log`, so `down()` removes exactly those
 *    rows and restores the old composite constraint. Legacy `price` /
 *    `quantity` columns and historical order snapshots are not touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketplace_ownership_audit_log')) {
            Schema::create('marketplace_ownership_audit_log', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('product_id');
                $table->unsignedInteger('vendor_id')->nullable();
                $table->string('action', 30);
                $table->text('reason')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index('product_id');
                $table->index('action');
            });
        }

        $platformVendorId = DB::table('marketplace_vendors')
            ->where('type', 'system')
            ->where('slug', 'platform')
            ->value('id');

        if (! $platformVendorId) {
            throw new RuntimeException('The Platform vendor is missing; run the vendor type migration first.');
        }

        $report = app(ProductOwnershipAudit::class)->run((int) $platformVendorId);

        if ($report['duplicates']->isNotEmpty() || $report['orphans']->isNotEmpty()) {
            $lines = $report['duplicates']->map(fn ($row) => "product #{$row->product_id} owned by vendors {$row->vendor_ids}")
                ->merge($report['orphans']->map(fn ($row) => "ownership row #{$row->id} (vendor #{$row->vendor_id}, product #{$row->product_id}) points to a missing record"))
                ->implode('; ');

            throw new RuntimeException(
                'Marketplace ownership cannot be made unique until these records are resolved manually: '.$lines
                .'. Run `php artisan marketplace:ownership-audit` for the full report. No data was changed.'
            );
        }

        DB::transaction(function () use ($report) {
            $now = now();

            foreach (array_chunk($report['assignments'], 500) as $chunk) {
                DB::table('marketplace_vendor_products')->insert(array_map(fn ($assignment) => [
                    'vendor_id' => $assignment['vendor_id'],
                    'product_id' => $assignment['product_id'],
                    'quantity' => 0,
                    'status' => $assignment['status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk));

                DB::table('marketplace_ownership_audit_log')->insert(array_map(fn ($assignment) => [
                    'product_id' => $assignment['product_id'],
                    'vendor_id' => $assignment['vendor_id'],
                    'action' => $assignment['action'],
                    'reason' => null,
                    'created_at' => $now,
                ], $chunk));
            }

            foreach (array_chunk($report['manual'], 500) as $chunk) {
                DB::table('marketplace_ownership_audit_log')->insert(array_map(fn ($entry) => [
                    'product_id' => $entry['product_id'],
                    'vendor_id' => null,
                    'action' => 'manual_review',
                    'reason' => $entry['reason'],
                    'created_at' => $now,
                ], $chunk));
            }
        });

        Schema::table('marketplace_vendor_products', function (Blueprint $table) {
            // The composite unique index also backs the vendor_id foreign key, so add a plain index first.
            $table->index('vendor_id', 'mkt_vendor_products_vendor_idx');
        });

        Schema::table('marketplace_vendor_products', function (Blueprint $table) {
            $table->dropUnique(['vendor_id', 'product_id']);

            $table->unique('product_id', 'mkt_vendor_products_product_unique');
        });
    }

    public function down(): void
    {
        Schema::table('marketplace_vendor_products', function (Blueprint $table) {
            if (! Schema::hasIndex('marketplace_vendor_products', ['vendor_id', 'product_id'], 'unique')) {
                $table->unique(['vendor_id', 'product_id']);
            }

            // MySQL needs some index on product_id for its foreign key before the unique one can go.
            if (! Schema::hasIndex('marketplace_vendor_products', 'marketplace_vendor_products_product_id_foreign')) {
                $table->index('product_id', 'marketplace_vendor_products_product_id_foreign');
            }
        });

        Schema::table('marketplace_vendor_products', function (Blueprint $table) {
            $table->dropUnique('mkt_vendor_products_product_unique');

            $table->dropIndex('mkt_vendor_products_vendor_idx');
        });

        if (Schema::hasTable('marketplace_ownership_audit_log')) {
            DB::table('marketplace_ownership_audit_log')
                ->whereIn('action', ['assigned_platform', 'assigned_vendor'])
                ->orderBy('id')
                ->chunk(500, function ($entries) {
                    foreach ($entries as $entry) {
                        DB::table('marketplace_vendor_products')
                            ->where('product_id', $entry->product_id)
                            ->where('vendor_id', $entry->vendor_id)
                            ->delete();
                    }
                });

            Schema::drop('marketplace_ownership_audit_log');
        }
    }
};
