<?php

namespace Webkul\Marketplace\Support;

/**
 * BagHub brand assets for the storefront (C8).
 *
 * Logo files live in `public/themes/shop/baghub/`. Until they are added the
 * views fall back to a text wordmark, so a missing file never breaks a page.
 */
class Brand
{
    public const NAME = 'BagHub';

    /**
     * Brand line, kept in English in both locales (it is part of the mark).
     */
    public const TAGLINE = 'Wholesale Made Simple';

    public const ASSET_DIR = 'themes/shop/baghub';

    public const STYLESHEET = __DIR__.'/../Resources/assets/css/baghub.css';

    /**
     * URL of the logo for light backgrounds, or null when no file is present.
     */
    public static function logoUrl(): ?string
    {
        foreach (['baghub-logo.svg', 'baghub-logo.png', 'baghub-logo.webp'] as $file) {
            $path = self::ASSET_DIR.'/'.$file;

            if (is_file(public_path($path))) {
                return asset($path);
            }
        }

        return null;
    }

    public static function stylesheet(): string
    {
        return is_file(self::STYLESHEET) ? (string) file_get_contents(self::STYLESHEET) : '';
    }

    /**
     * Plain "Chat on WhatsApp" link (no pre-filled product text: D9 is after
     * MVP). Null when no number is configured.
     */
    public static function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) core()->getConfigData('marketplace.storefront.whatsapp_number'));

        return $digits ? 'https://wa.me/'.$digits : null;
    }
}
