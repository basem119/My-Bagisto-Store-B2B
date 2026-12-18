<?php

namespace Webkul\Marketplace\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Webkul\Marketplace\Support\Brand;
use Webkul\Theme\Models\Section;

/**
 * BagHub home page content (C8): puts the BagHub banners in the home page
 * image carousel of every channel, both linking to /marketplace. Store
 * content only (no accounts), so it is safe in any environment:
 *
 *   php artisan db:seed --class="Webkul\Marketplace\Database\Seeders\BagHubStorefrontSeeder"
 *
 * It writes the carousel theme section through Bagisto's own Section model,
 * the same record Admin > Appearance > Themes edits; no core file is touched.
 * The carousel's slides are replaced (Bagisto's demo fashion slides go), and
 * any unpublished carousel draft is discarded. Running it again is harmless.
 */
class BagHubStorefrontSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (core()->getAllChannels() as $channel) {
                $this->seedCarousel($channel);
            }
        });

        $this->command?->info('BagHub home page banners set.');
    }

    protected function seedCarousel($channel): Section
    {
        $themeCode = $channel->theme ?: 'default';

        $section = Section::query()
            ->where('channel_id', $channel->id)
            ->where('theme_code', $themeCode)
            ->where('type', Section::IMAGE_CAROUSEL)
            ->orderBy('sort_order')
            ->first();

        if (! $section) {
            $section = new Section([
                'channel_id' => $channel->id,
                'theme_code' => $themeCode,
                'type' => Section::IMAGE_CAROUSEL,
                'name' => 'BagHub Banners',
                'sort_order' => 1,
            ]);
        }

        $section->status = 1;

        $locales = $channel->locales->pluck('code')
            ->push(config('app.fallback_locale', 'en'))
            ->unique();

        foreach ($locales as $locale) {
            $translation = $section->translateOrNew($locale);

            $translation->options = ['images' => $this->slides($locale)];
            $translation->draft_options = null;
        }

        $section->save();

        return $section;
    }

    /**
     * Carousel slides in Bagisto's shape (image, link, title) plus BagHub's
     * `mobile_image`. The title is the image's alt text. Arabic locales get
     * the `-ar` artwork.
     */
    protected function slides(string $locale): array
    {
        return array_map(fn (array $banner) => array_filter([
            'image' => $banner['image'],
            'mobile_image' => $banner['mobile_image'] ?? null,
            'link' => $banner['link'],
            'title' => $banner['title'][$locale] ?? $banner['title']['en'],
        ]), Brand::homeBanners($locale));
    }
}
