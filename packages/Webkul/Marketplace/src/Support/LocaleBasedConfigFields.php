<?php

namespace Webkul\Marketplace\Support;

/**
 * Marks Bagisto system-config fields (config('core')) as channel- and
 * locale-based, so storefront texts such as the header offer can differ per
 * language. Bagisto's own field definitions are not edited: the flags are
 * added to the merged config after every provider has booted.
 */
class LocaleBasedConfigFields
{
    /**
     * @param  array<int, string>  $fields  Full field codes, e.g. general.content.header_offer.title
     */
    public static function apply(array $fields): void
    {
        if (! $fields) {
            return;
        }

        $items = config('core', []);

        foreach ($items as $index => $item) {
            if (empty($item['key']) || empty($item['fields'])) {
                continue;
            }

            foreach ($item['fields'] as $fieldIndex => $field) {
                if (in_array($item['key'].'.'.($field['name'] ?? ''), $fields, true)) {
                    $items[$index]['fields'][$fieldIndex]['channel_based'] = true;
                    $items[$index]['fields'][$fieldIndex]['locale_based'] = true;
                }
            }
        }

        config(['core' => $items]);
    }
}
