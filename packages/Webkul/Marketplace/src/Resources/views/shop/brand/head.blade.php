@php
    $brandFavicon = \Webkul\Marketplace\Support\Brand::favicon();
    $touchIcon = \Webkul\Marketplace\Support\Brand::assetUrl('apple-touch-icon.png');
    // A favicon uploaded on the channel in the admin still wins over the brand file.
    $useBrandFavicon = $brandFavicon && ! core()->getCurrentChannel()?->favicon;
@endphp

{{-- BagHub brand layer: font + tokens, on Bagisto's head.after hook (after the shop CSS). --}}
<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
<style data-baghub-brand>
{!! \Webkul\Marketplace\Support\Brand::stylesheet() !!}
</style>

{{-- Tab and app icons. --}}
@if ($useBrandFavicon)
    {{-- Drop Bagisto's default 16x16 icon link so browsers cannot prefer it over ours. --}}
    <script>document.querySelectorAll('link[rel="icon"]:not([data-baghub-icon])').forEach(function (l) { l.remove(); });</script>
    <link rel="icon" href="{{ $brandFavicon['href'] }}" type="{{ $brandFavicon['type'] }}" sizes="{{ $brandFavicon['sizes'] }}" data-baghub-icon>

    @if (
        $brandFavicon['sizes'] !== '192x192'
        && $icon192 = \Webkul\Marketplace\Support\Brand::assetUrl('icon-192.png')
    )
        <link rel="icon" href="{{ $icon192 }}" type="image/png" sizes="192x192" data-baghub-icon>
    @endif
@endif

@if ($touchIcon)
    <link rel="apple-touch-icon" href="{{ $touchIcon }}" sizes="180x180">
@endif

<link rel="manifest" href="{{ route('marketplace.shop.manifest') }}">
<meta name="theme-color" content="#0F2D5B">
