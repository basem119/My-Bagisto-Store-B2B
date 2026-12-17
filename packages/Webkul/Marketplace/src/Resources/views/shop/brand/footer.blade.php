@php
    // White logo straight on the navy strip; without it, the wordmark sits on a white tile.
    $brandLogo = \Webkul\Marketplace\Support\Brand::logoUrl('dark');
    $whatsappUrl = \Webkul\Marketplace\Support\Brand::whatsappUrl();
@endphp

{{-- BagHub brand strip under Bagisto's footer (footer.after hook). --}}
<div class="bh-footer" data-baghub-footer>
    <div class="bh-footer__inner">
        <div class="bh-footer__brand">
            @if ($brandLogo)
                <img
                    class="bh-footer__logo-img"
                    src="{{ $brandLogo }}"
                    alt="{{ \Webkul\Marketplace\Support\Brand::NAME }}"
                    width="614"
                    height="240"
                    loading="lazy"
                >
            @else
                <span class="bh-footer__logo">
                    <span class="bh-wordmark" role="img" aria-label="{{ \Webkul\Marketplace\Support\Brand::NAME }}">Bag<span>Hub</span></span>
                </span>
            @endif

            <span class="bh-footer__text">
                <strong lang="en">{{ \Webkul\Marketplace\Support\Brand::TAGLINE }}</strong>
                <span>@lang('marketplace::app.brand.footer-line')</span>
            </span>
        </div>

        <div class="bh-row">
            <a href="{{ route('marketplace.shop.index') }}" class="bh-footer__link">@lang('marketplace::app.brand.browse')</a>

            @if ($whatsappUrl)
                <a href="{{ $whatsappUrl }}" class="bh-btn bh-btn--primary" target="_blank" rel="noopener">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 0 1-13.4 7.9L3 21l1.1-4.5A9 9 0 1 1 21 12z"/></svg>
                    @lang('marketplace::app.brand.whatsapp')
                </a>
            @endif
        </div>
    </div>
</div>
