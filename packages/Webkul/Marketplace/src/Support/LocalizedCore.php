<?php

namespace Webkul\Marketplace\Support;

use NumberFormatter;
use Webkul\Core\Contracts\Currency;
use Webkul\Core\Core;

/**
 * Bagisto's `core()` with locale-aware money formatting.
 *
 * Bagisto formats prices with the app locale and the one symbol stored on the
 * currency, so Arabic pages showed Arabic-Indic digits next to a Latin "E£"
 * (‏١٬٩٨٠٫٥٠ E£). For locales listed in `marketplace.localization.number_locales`
 * this uses the configured ICU locale and per-locale symbol instead
 * (1,980.50 ج.م). Every other locale, and every other Core method, is
 * Bagisto's own.
 */
class LocalizedCore extends Core
{
    public function formatCurrency(?float $price, Currency $currency): string
    {
        $locale = app()->getLocale();

        $numberLocale = config("marketplace.localization.number_locales.{$locale}");

        if (! $numberLocale) {
            return parent::formatCurrency($price, $currency);
        }

        $formatter = new NumberFormatter($numberLocale, NumberFormatter::CURRENCY);

        $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $currency->decimal ?? 2);

        $symbol = config("marketplace.localization.currency_symbols.{$locale}.{$currency->code}")
            ?: $currency->symbol;

        if (! $symbol) {
            return $formatter->formatCurrency((float) $price, $currency->code);
        }

        $formatter->setSymbol(NumberFormatter::CURRENCY_SYMBOL, $symbol);

        return $formatter->format((float) $price);
    }
}
