# Arabic and English (localization)

Arabic is BagHub's main language and English is the second one. Any string that isn't translated yet falls back to English (`APP_FALLBACK_LOCALE=en`).

## Set up a database

Run this once per database. It is safe to run again.

```
php artisan baghub:localization --default=ar
php artisan optimize:clear
```

The command:

- creates the Arabic (`ar`, right to left) and English (`en`) locales, and fixes the direction if Arabic already exists as left to right;
- links both locales to every channel and, with `--default=ar`, makes Arabic the default language of every channel;
- gives Arabic a starting copy of the existing English content: categories, attributes and options, CMS pages, home page sections, channel texts (SEO), B2B company attributes, and product names and descriptions. Stock Bagisto and B2B Suite texts are translated from their own Arabic seed translations, and the rest stays in English until an admin translates it. A copy that an admin has edited is never overwritten;
- adds country names in Arabic and English (from the ICU data in PHP's `intl` extension);
- stores Arabic values for the per-language storefront settings, such as the header offer;
- rebuilds the product index (skip that with `--skip-reindex`).

To get the Arabic product names for the QA catalog, run the setup command before `MarketplaceQaSeeder`, or run the seeder again afterwards.

On a fresh install, `.env.example` already sets `APP_LOCALE=ar` and `APP_ALLOWED_LOCALES=ar,en`, so Bagisto's installer seeds its stock content in both languages.

## Where things live

| What | Where |
|---|---|
| Locale list, digit style, currency sign, per-language settings | `packages/Webkul/Marketplace/src/Config/localization.php` (`marketplace.localization`) |
| Marketplace strings | `packages/Webkul/Marketplace/src/Resources/lang/{en,ar}/app.php` |
| Fixes for Bagisto and B2B Suite strings that ship in English | `lang/vendor/{admin,shop,b2b}/ar/app.php` (merged over the package files, so `vendor/` and the core packages stay untouched) |
| Setup command | `php artisan baghub:localization` (`LocalizationSetupService`) |
| Tests | `packages/Webkul/Marketplace/tests/Feature/MarketplaceLocalizationTest.php` |

When you add a string, add it to both `en/app.php` and `ar/app.php`. A test fails if an English Marketplace key has no Arabic one.

## Behavior

- **Direction.** The storefront, vendor portal and admin set `dir="rtl"` from the locale's direction. Marketplace styles use logical properties (`inset-inline-start`, `text-align: start`), and emails, phone numbers and SKUs are marked `dir="ltr"`.
- **Fonts.** The storefront and the admin use IBM Plex Sans Arabic in Arabic. Bagisto's Poppins has no Arabic letters.
- **Prices.** In Arabic, prices use Western digits and the Arabic pound sign: `1,980.50 ج.م`. For Arabic-Indic digits (`١٬٩٨٠٫٥٠ ج.م`), set `BAGHUB_ARABIC_DIGITS=true`. English is unchanged (`E£1,980.50`).
- **Dates.** Month names follow the page language (`16 ديسمبر 2026`).
- **Admin language.** The admin opens in the channel's default language. Each admin can switch with the English | العربية control at the bottom corner (or `?admin_locale=en`), and the choice is remembered for the session.
- **Storefront language.** The language switcher in the header, or `?locale=en`.
- **Per-language settings.** Admin > Configure > General > Content > header offer now has a value per language (choose the language at the top of the page).
- **Order status labels** (Pending, Processing...) are translated.
- **PDF invoices.** Bagisto renders right-to-left PDFs with mPDF.

## Not covered yet

- Order item names are copied onto the order when it is placed, so orders placed in English keep English item names.
- Customer group names, channel names stored on old orders, and data typed by users (addresses, company names) are not translated.
