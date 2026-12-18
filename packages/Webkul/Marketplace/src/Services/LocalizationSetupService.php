<?php

namespace Webkul\Marketplace\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Locale;

/**
 * Sets up the platform locales from `marketplace.localization` (Arabic main,
 * English second). Idempotent and additive: it never deletes or overwrites a
 * translation that already exists.
 *
 *  1. Creates the configured locales in Bagisto's `locales` table (fixing the
 *     direction of an existing one, e.g. Arabic must be `rtl`).
 *  2. Attaches every configured locale to every channel.
 *  3. Optionally makes one locale the default of every channel.
 *  4. Gives each new locale a starting copy of the source locale's content
 *     (categories, attributes, CMS pages, theme sections, channel texts,
 *     B2B company attributes, per-locale product values), translated with
 *     Bagisto's and B2B Suite's own installer translations where the text is
 *     a stock one. Admins then translate the rest in the admin.
 *  5. Adds country names in each locale from the ICU data (intl).
 */
class LocalizationSetupService
{
    /**
     * Translation tables copied from the source locale: table => foreign key.
     */
    protected const TRANSLATION_TABLES = [
        'category_translations' => 'category_id',
        'attribute_translations' => 'attribute_id',
        'attribute_option_translations' => 'attribute_option_id',
        'cms_page_translations' => 'cms_page_id',
        'channel_translations' => 'channel_id',
        'theme_section_translations' => 'section_id',
        'b2b_company_attribute_translations' => 'company_attribute_id',
        'b2b_company_attribute_group_translations' => 'company_attribute_group_id',
        'b2b_company_attribute_option_translations' => 'company_attribute_option_id',
    ];

    /**
     * Columns translated by whole-value lookup in the installer dictionary.
     */
    protected const EXACT_COLUMNS = ['name', 'label', 'page_title', 'meta_title', 'description', 'maintenance_mode_text'];

    /**
     * Columns holding HTML built from installer sentences.
     */
    protected const HTML_COLUMNS = ['html_content'];

    /**
     * Columns holding JSON (theme section options) whose string leaves are
     * looked up one by one.
     */
    protected const JSON_COLUMNS = ['options', 'draft_options', 'home_seo'];

    /**
     * @return array<string, mixed> What was done, for the command output.
     */
    public function setup(?string $defaultLocale = null): array
    {
        $configured = config('marketplace.localization.locales', []);

        if ($defaultLocale !== null && ! array_key_exists($defaultLocale, $configured)) {
            throw new InvalidArgumentException("Locale [{$defaultLocale}] is not configured in marketplace.localization.locales.");
        }

        return DB::transaction(function () use ($configured, $defaultLocale) {
            $report = ['locales_created' => [], 'channels_attached' => 0, 'default' => null, 'rows_copied' => [], 'countries' => 0];

            $localeIds = [];

            foreach ($configured as $code => $definition) {
                $existing = DB::table('locales')->where('code', $code)->first();

                if (! $existing) {
                    $localeIds[$code] = DB::table('locales')->insertGetId([
                        'code' => $code,
                        'name' => $definition['name'],
                        'direction' => $definition['direction'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $report['locales_created'][] = $code;

                    continue;
                }

                if ($existing->direction !== $definition['direction']) {
                    DB::table('locales')->where('id', $existing->id)->update([
                        'direction' => $definition['direction'],
                        'updated_at' => now(),
                    ]);
                }

                $localeIds[$code] = $existing->id;
            }

            foreach (DB::table('channels')->pluck('id') as $channelId) {
                foreach ($localeIds as $localeId) {
                    $report['channels_attached'] += DB::table('channel_locales')->insertOrIgnore([
                        'channel_id' => $channelId,
                        'locale_id' => $localeId,
                    ]);
                }
            }

            if ($defaultLocale !== null) {
                DB::table('channels')->update(['default_locale_id' => $localeIds[$defaultLocale]]);

                $report['default'] = $defaultLocale;
            }

            $source = config('marketplace.localization.source_locale', 'en');

            foreach ($localeIds as $code => $localeId) {
                if ($code === $source) {
                    continue;
                }

                $dictionary = $this->dictionary($source, $code);

                foreach (self::TRANSLATION_TABLES as $table => $foreignKey) {
                    $report['rows_copied'][$table] = ($report['rows_copied'][$table] ?? 0)
                        + $this->copyTranslations($table, $foreignKey, $source, $code, $localeId, $dictionary);
                }

                $report['rows_copied']['product_attribute_values'] = ($report['rows_copied']['product_attribute_values'] ?? 0)
                    + $this->copyProductValues($source, $code);
            }

            foreach (array_keys($localeIds) as $code) {
                $report['countries'] += $this->addCountryNames($code);
            }

            $report['config_values'] = $this->seedConfigValues();

            return $report;
        });
    }

    /**
     * English => target text map built from Bagisto's installer and B2B
     * Suite's seeder translations (the texts stock data was created from).
     *
     * @return array<string, string>
     */
    public function dictionary(string $source, string $target): array
    {
        $map = [];

        foreach (['installer::app.seeders', 'b2b::app.seeders'] as $key) {
            $from = trans($key, [], $source);
            $to = trans($key, [], $target);

            if (! is_array($from) || ! is_array($to)) {
                continue;
            }

            $to = Arr::dot($to);

            foreach (Arr::dot($from) as $path => $text) {
                if (is_string($text) && isset($to[$path]) && is_string($to[$path]) && trim($text) !== '' && $to[$path] !== $text) {
                    $map[$text] ??= $to[$path];
                }
            }
        }

        return $map;
    }

    /**
     * Copies source-locale rows missing in the target locale. A target row
     * that is still an untouched copy of the source row (nobody translated
     * it yet) is translated again, so later dictionary improvements apply;
     * a row an admin has edited is never changed.
     */
    protected function copyTranslations(string $table, string $foreignKey, string $source, string $target, int $targetLocaleId, array $dictionary): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $hasLocaleId = Schema::hasColumn($table, 'locale_id');

        $existing = DB::table($table)->where('locale', $target)->get()->keyBy($foreignKey);

        $copied = 0;

        foreach (DB::table($table)->where('locale', $source)->get() as $row) {
            $values = (array) $row;

            unset($values['id']);

            $values['locale'] = $target;

            if ($hasLocaleId) {
                $values['locale_id'] = $targetLocaleId;
            }

            $translated = $this->translateRow($values, $dictionary);

            $current = $existing->get($row->{$foreignKey});

            if (! $current) {
                DB::table($table)->insert($translated);

                $copied++;

                continue;
            }

            $untouchedCopy = collect($this->textColumns($values))
                ->every(fn ($column) => $this->sameText($column, $current->{$column} ?? null, $values[$column]));

            $changes = array_diff_assoc(
                array_intersect_key($translated, array_flip($this->textColumns($values))),
                (array) $current
            );

            if ($untouchedCopy && $changes) {
                DB::table($table)->where('id', $current->id)->update($changes);

                $copied++;
            }
        }

        return $copied;
    }

    /**
     * @return array<int, string>
     */
    protected function textColumns(array $values): array
    {
        return array_values(array_filter(
            array_keys($values),
            fn ($column) => in_array($column, [...self::EXACT_COLUMNS, ...self::HTML_COLUMNS, ...self::JSON_COLUMNS], true)
        ));
    }

    /**
     * JSON columns are compared decoded, because re-encoding changes escaping.
     */
    protected function sameText(string $column, mixed $a, mixed $b): bool
    {
        if (in_array($column, self::JSON_COLUMNS, true) && is_string($a) && is_string($b)) {
            return json_decode($a, true) === json_decode($b, true);
        }

        return $a === $b;
    }

    protected function translateRow(array $values, array $dictionary): array
    {
        foreach ($values as $column => $value) {
            if (! is_string($value) || $value === '') {
                continue;
            }

            if (in_array($column, self::EXACT_COLUMNS, true)) {
                $values[$column] = $dictionary[$value] ?? $value;
            } elseif (in_array($column, self::HTML_COLUMNS, true)) {
                $values[$column] = $this->translateHtml($value, $dictionary);
            } elseif (in_array($column, self::JSON_COLUMNS, true)) {
                $values[$column] = $this->translateJson($value, $dictionary);
            }
        }

        return $values;
    }

    /**
     * Copies per-locale product attribute values (name, description, URL
     * key...) missing in the target locale, so products are not nameless
     * there. `unique_id` is "[channel|]locale|product|attribute".
     */
    protected function copyProductValues(string $source, string $target): int
    {
        $copied = 0;

        foreach (DB::table('product_attribute_values')->where('locale', $source)->get() as $row) {
            $exists = DB::table('product_attribute_values')
                ->where('locale', $target)
                ->where('channel', $row->channel)
                ->where('product_id', $row->product_id)
                ->where('attribute_id', $row->attribute_id)
                ->exists();

            if ($exists) {
                continue;
            }

            $values = (array) $row;

            unset($values['id']);

            $values['locale'] = $target;
            $values['unique_id'] = implode('|', array_filter([$row->channel, $target, $row->product_id, $row->attribute_id], fn ($part) => $part !== null && $part !== ''));

            DB::table('product_attribute_values')->insert($values);

            $copied++;
        }

        return $copied;
    }

    /**
     * Country names in the given locale from ICU, for countries without one.
     */
    protected function addCountryNames(string $locale): int
    {
        if (! class_exists(Locale::class) || ! Schema::hasTable('country_translations')) {
            return 0;
        }

        $existing = DB::table('country_translations')->where('locale', $locale)->pluck('country_id')->flip();

        $rows = [];

        foreach (DB::table('countries')->get(['id', 'code']) as $country) {
            if ($existing->has($country->id)) {
                continue;
            }

            $name = Locale::getDisplayRegion('-'.$country->code, $locale);

            if ($name === '' || $name === $country->code) {
                continue;
            }

            $rows[] = ['country_id' => $country->id, 'locale' => $locale, 'name' => $name];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('country_translations')->insert($chunk);
        }

        return count($rows);
    }

    /**
     * Starting per-channel, per-locale values for the locale-based settings
     * (marketplace.localization.config_values). A value stored before the
     * field became locale-based (no locale) is kept for the source locale.
     */
    protected function seedConfigValues(): int
    {
        $written = 0;

        $channels = DB::table('channels')->pluck('code');

        $source = config('marketplace.localization.source_locale', 'en');

        foreach (config('marketplace.localization.locale_based_config_fields', []) as $code) {
            $legacy = DB::table('core_config')->where('code', $code)->whereNull('locale_code')->first();

            foreach ($channels as $channel) {
                $values = [];

                if ($legacy) {
                    $values[$source] = $legacy->value;
                }

                foreach (config('marketplace.localization.config_values', []) as $locale => $localeValues) {
                    if (isset($localeValues[$code])) {
                        $values[$locale] = $localeValues[$code];
                    }
                }

                foreach ($values as $locale => $value) {
                    $exists = DB::table('core_config')
                        ->where('code', $code)
                        ->where('channel_code', $channel)
                        ->where('locale_code', $locale)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DB::table('core_config')->insert([
                        'code' => $code,
                        'value' => $value,
                        'channel_code' => $channel,
                        'locale_code' => $locale,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $written++;
                }
            }
        }

        return $written;
    }

    protected function translateHtml(string $html, array $dictionary): string
    {
        $entries = array_filter($dictionary, fn ($from) => mb_strlen($from) >= 12, ARRAY_FILTER_USE_KEY);

        uksort($entries, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return strtr($html, $entries);
    }

    protected function translateJson(string $json, array $dictionary): string
    {
        $data = json_decode($json, true);

        if (! is_array($data)) {
            return $json;
        }

        array_walk_recursive($data, function (&$value) use ($dictionary) {
            if (! is_string($value)) {
                return;
            }

            $value = $dictionary[$value] ?? $this->translateHtml($value, $dictionary);
        });

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
