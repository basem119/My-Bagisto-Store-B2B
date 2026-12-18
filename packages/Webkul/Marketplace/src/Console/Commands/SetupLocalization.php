<?php

namespace Webkul\Marketplace\Console\Commands;

use Illuminate\Console\Command;
use Webkul\Marketplace\Services\LocalizationSetupService;

/**
 * php artisan baghub:localization --default=ar
 *
 * Creates the platform locales (Arabic, English), attaches them to every
 * channel, optionally makes one the default, and gives new locales a starting
 * copy of the existing content. Safe to run again.
 */
class SetupLocalization extends Command
{
    protected $signature = 'baghub:localization
        {--default= : Locale to make the default of every channel, e.g. ar}
        {--skip-reindex : Do not rebuild the product flat index afterwards}';

    protected $description = 'Set up the BagHub locales (Arabic main, English second) and copy starting content to new locales.';

    public function handle(LocalizationSetupService $service): int
    {
        $default = $this->option('default') ?: null;

        $report = $service->setup($default);

        $this->info('Locales created: '.($report['locales_created'] ? implode(', ', $report['locales_created']) : 'none (already there)'));
        $this->info('Channel locale links added: '.$report['channels_attached']);
        $this->info('Default locale: '.($report['default'] ?? 'unchanged'));

        foreach ($report['rows_copied'] as $table => $count) {
            if ($count) {
                $this->line("  copied {$count} row(s) into {$table}");
            }
        }

        $this->info('Country names added: '.$report['countries']);
        $this->info('Per-language settings added: '.$report['config_values']);

        if (! $this->option('skip-reindex')) {
            $this->info('Rebuilding the product flat index...');

            $this->call('indexer:index', ['--type' => ['flat']]);
        }

        $this->info('Done. Clear caches with: php artisan optimize:clear');

        return self::SUCCESS;
    }
}
