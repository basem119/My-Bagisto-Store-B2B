@php
    $brandLogo = \Webkul\Marketplace\Support\Brand::logoUrl();
    $isMobile = ($variant ?? 'desktop') === 'mobile';
@endphp

{{-- Rendered on the header's logo.before hook; baghub.css hides Bagisto's default logo link right after it. --}}
<a
    href="{{ route('shop.home.index') }}"
    class="bh-header-brand {{ $isMobile ? 'bh-header-brand--mobile' : '' }}"
    aria-label="{{ \Webkul\Marketplace\Support\Brand::NAME }}, @lang('marketplace::app.brand.home')"
    data-baghub-logo
>
    @if ($brandLogo)
        <img src="{{ $brandLogo }}" alt="{{ \Webkul\Marketplace\Support\Brand::NAME }}" width="132" height="44">
    @else
        <span class="bh-wordmark" aria-hidden="true">Bag<span>Hub</span></span>
    @endif

    @unless ($isMobile)
        <span class="bh-tagline" lang="en">{{ \Webkul\Marketplace\Support\Brand::TAGLINE }}</span>
    @endunless
</a>
