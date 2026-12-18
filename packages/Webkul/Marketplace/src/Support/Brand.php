<?php

namespace Webkul\Marketplace\Support;

/**
 * BagHub brand assets for the storefront (C8).
 *
 * Files live in `public/themes/shop/baghub/`. Every lookup checks the file is
 * there first, so a missing file falls back (wordmark, Bagisto icon) instead of
 * breaking a page.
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
     * Logo files: `light` for white backgrounds (header), `dark` for the navy
     * footer strip. First file found wins.
     */
    public const LOGOS = [
        'light' => ['baghub-logo-horizontal.svg', 'baghub-logo-horizontal.png', 'baghub-logo.png'],
        'dark' => ['baghub-logo-horizontal-white.svg', 'baghub-logo-horizontal-white.png'],
    ];

    /**
     * Home page carousel slides, written by BagHubStorefrontSeeder. Paths are
     * relative to `public/`, like Bagisto's own `storage/...` slide paths.
     * `mobile_image` is BagHub's addition: brand/mobile-banner.blade.php swaps
     * it in on phones before Vue mounts the carousel. Arabic artwork is picked
     * by homeBanners().
     */
    public const HOME_BANNERS = [
        [
            'image' => self::ASSET_DIR.'/home-banner-1-desktop.webp',
            'mobile_image' => self::ASSET_DIR.'/home-banner-1-mobile.webp',
            'link' => '/marketplace',
            'title' => ['en' => 'BagHub: Wholesale Made Simple', 'ar' => 'باج هب: تجارة الجملة ببساطة'],
        ],
        [
            'image' => self::ASSET_DIR.'/home-banner-2-desktop.webp',
            'link' => '/marketplace',
            'title' => ['en' => 'Bags and accessories from trusted suppliers', 'ar' => 'حقائب وإكسسوارات من موردين موثوقين'],
        ],
    ];

    /**
     * Home page slides for one locale. Arabic (and any `ar_*` locale) gets the
     * `-ar` artwork (home-banner-1-desktop-ar.webp etc.) when that file is in
     * the brand folder; every other locale, or a missing `-ar` file, keeps the
     * English image.
     *
     * @return array<int, array{image: string, mobile_image?: string, link: string, title: array<string, string>}>
     */
    public static function homeBanners(string $locale): array
    {
        return array_map(function (array $banner) use ($locale) {
            foreach (['image', 'mobile_image'] as $key) {
                if (isset($banner[$key])) {
                    $banner[$key] = self::localizedImage($banner[$key], $locale);
                }
            }

            return $banner;
        }, self::HOME_BANNERS);
    }

    /**
     * `dir/name.webp` -> `dir/name-ar.webp` for Arabic when that file exists.
     */
    public static function localizedImage(string $path, string $locale): string
    {
        if (! preg_match('/^ar(?:[_-]|$)/i', $locale)) {
            return $path;
        }

        $arabic = preg_replace('/(\.[a-z0-9]+)$/i', '-ar$1', $path);

        return is_file(public_path($arabic)) ? $arabic : $path;
    }

    /**
     * URL of a file in the brand folder, or null when it is not there.
     */
    public static function assetUrl(string $file): ?string
    {
        $path = self::ASSET_DIR.'/'.$file;

        return is_file(public_path($path)) ? asset($path) : null;
    }

    /**
     * Logo URL for `light` (header) or `dark` (navy footer), or null.
     */
    public static function logoUrl(string $background = 'light'): ?string
    {
        foreach (self::LOGOS[$background] ?? [] as $file) {
            if ($url = self::assetUrl($file)) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Browser tab icon: favicon.ico, else the 192 px PNG. Null when neither exists.
     *
     * @return array{href: string, type: string, sizes: string}|null
     */
    public static function favicon(): ?array
    {
        if ($url = self::assetUrl('favicon.ico')) {
            return ['href' => $url, 'type' => 'image/x-icon', 'sizes' => 'any'];
        }

        if ($url = self::assetUrl('icon-192.png')) {
            return ['href' => $url, 'type' => 'image/png', 'sizes' => '192x192'];
        }

        return null;
    }

    /**
     * Web app manifest (Add to Home Screen) with the 192 and 512 px icons.
     */
    public static function manifest(): array
    {
        $icons = [];

        foreach (['192', '512'] as $size) {
            if ($url = self::assetUrl("icon-{$size}.png")) {
                $icons[] = ['src' => $url, 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => 'any'];
            }
        }

        return [
            'name' => self::NAME.' - '.self::TAGLINE,
            'short_name' => self::NAME,
            'start_url' => url('/'),
            'display' => 'standalone',
            'background_color' => '#F6F7F9',
            'theme_color' => '#0F2D5B',
            'icons' => $icons,
        ];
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
