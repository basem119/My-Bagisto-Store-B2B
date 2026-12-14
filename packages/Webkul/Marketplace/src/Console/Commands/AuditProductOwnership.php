<?php

namespace Webkul\Marketplace\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Marketplace\Services\ProductOwnershipAudit;

/**
 * Read-only report of Marketplace product ownership. Never changes data.
 */
class AuditProductOwnership extends Command
{
    protected $signature = 'marketplace:ownership-audit';

    protected $description = 'Report duplicate, orphaned, unowned and ambiguous Marketplace product ownership (read-only).';

    public function handle(ProductOwnershipAudit $audit): int
    {
        $platformId = Schema::hasColumn('marketplace_vendors', 'type')
            ? DB::table('marketplace_vendors')->where('type', 'system')->value('id')
            : null;

        $report = $audit->run($platformId ? (int) $platformId : null);

        $this->info('Platform vendor: '.($platformId ? "#{$platformId}" : 'not created yet'));
        $this->line('Products without an ownership row: '.$report['unowned_count']);

        $this->newLine();
        $this->info('Duplicate ownership ('.$report['duplicates']->count().') — must be resolved manually:');
        $this->table(['Product', 'Owner rows', 'Vendor ids'], $report['duplicates']->map(fn ($row) => [$row->product_id, $row->owner_count, $row->vendor_ids])->all());

        $this->info('Orphaned ownership rows ('.$report['orphans']->count().'):');
        $this->table(['Row', 'Vendor', 'Product'], $report['orphans']->map(fn ($row) => [$row->id, $row->vendor_id, $row->product_id])->all());

        $this->info('Ambiguous families left for manual review ('.count($report['manual']).'):');
        $this->table(['Product', 'Reason'], array_map(fn ($entry) => [$entry['product_id'], $entry['reason']], $report['manual']));

        $byAction = collect($report['assignments'])->countBy('action');
        $this->info('Rows the ownership migration would create: '.count($report['assignments'])
            .' (Platform: '.($byAction['assigned_platform'] ?? 0).', vendor: '.($byAction['assigned_vendor'] ?? 0).')');

        return $report['duplicates']->isEmpty() && $report['orphans']->isEmpty() ? self::SUCCESS : self::FAILURE;
    }
}
