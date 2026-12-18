<?php

/**
 * BagHub localization (merged as `marketplace.localization`).
 *
 * Arabic is the platform's main language, English the second one. The
 * locales themselves live in Bagisto's `locales` table; run
 * `php artisan baghub:localization --default=ar` to create them, attach them
 * to every channel and make Arabic the default (see docs/LOCALIZATION.md).
 */
return [
    /**
     * Locales the platform offers, in the order shown in the language switcher.
     * `direction` is written to Bagisto's `locales` table and drives the
     * `dir` attribute of the storefront, admin and vendor portal.
     */
    'locales' => [
        'ar' => ['name' => 'العربية', 'direction' => 'rtl'],
        'en' => ['name' => 'English', 'direction' => 'ltr'],
    ],

    /**
     * Locale suggested by the setup command for `--default`.
     */
    'default_locale' => env('BAGHUB_DEFAULT_LOCALE', 'ar'),

    /**
     * Locale whose content (category names, CMS pages, product names...) is
     * copied to a newly added locale as a starting point, so no page renders
     * empty until it is translated.
     */
    'source_locale' => 'en',

    /**
     * ICU locale used to format money for each app locale. Arabic uses
     * Western digits by default (1,980.50 ج.م), the common choice for
     * Egyptian commerce. Set BAGHUB_ARABIC_DIGITS=true for Arabic-Indic
     * digits (١٬٩٨٠٫٥٠ ج.م). Locales not listed keep Bagisto's formatting.
     */
    'number_locales' => [
        'ar' => env('BAGHUB_ARABIC_DIGITS', false) ? 'ar_EG' : 'ar_EG@numbers=latn',
    ],

    /**
     * Bagisto admin settings (Configure) that are plain text shown on every
     * storefront page but stored once for all languages. They are made
     * per-channel and per-locale, so each language gets its own text.
     */
    'locale_based_config_fields' => [
        'general.content.header_offer.title',
        'general.content.header_offer.redirection_title',
    ],

    /**
     * Starting values for those settings in each locale, written by the setup
     * command only where no value is stored yet.
     */
    'config_values' => [
        'ar' => [
            'general.content.header_offer.title' => 'احصل على خصم يصل إلى 40% على طلبك الأول',
            'general.content.header_offer.redirection_title' => 'تسوق الآن',
        ],
    ],

    /**
     * Currency symbol per app locale, overriding the single symbol stored on
     * the currency (E£), so Arabic pages read "ج.م" instead of a Latin sign.
     */
    'currency_symbols' => [
        'ar' => [
            'EGP' => 'ج.م',
        ],
    ],
];
