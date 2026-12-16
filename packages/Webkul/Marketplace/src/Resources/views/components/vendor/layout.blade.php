@props(['vendor', 'active' => 'dashboard', 'title' => null])

@php
    $links = [
        'dashboard' => route('marketplace.vendor.dashboard', $vendor->slug),
        'orders' => route('marketplace.vendor.orders.index', $vendor->slug),
        'products' => route('marketplace.vendor.products.index', $vendor->slug),
        'team' => route('marketplace.vendor.team.index', $vendor->slug),
        'profile' => route('marketplace.vendor.profile.edit', $vendor->slug),
    ];
@endphp

{{-- Vendor portal shell (/vendor/{slug}/...): navy side nav from the BagHub design, inside the shop layout. --}}
<x-shop::layouts>
    <x-slot:title>
        {{ $title ?? $vendor->name }}
    </x-slot>

    <div class="bh-page">
        <div class="bh-portal">
            <nav class="bh-portal__nav" aria-label="@lang('marketplace::app.vendor.nav.label')">
                <span class="bh-portal__vendor">{{ $vendor->name }}</span>
                <span class="bh-portal__meta">
                    @lang('marketplace::app.vendor.nav.portal') ·
                    @lang('marketplace::app.vendor-status.'.$vendor->status->value)
                </span>

                @foreach ($links as $key => $url)
                    <a
                        href="{{ $url }}"
                        class="bh-portal__link"
                        @if ($active === $key) aria-current="page" @endif
                    >
                        @lang('marketplace::app.vendor.nav.'.$key)
                    </a>
                @endforeach

                <span class="bh-portal__sep" aria-hidden="true"></span>

                <a href="{{ route('marketplace.shop.index') }}" class="bh-portal__link">@lang('marketplace::app.vendor.nav.marketplace')</a>
                <a href="{{ route('shop.customers.account.index') }}" class="bh-portal__link">@lang('marketplace::app.vendor.nav.account')</a>
            </nav>

            <main class="bh-portal__main">
                @include('marketplace::partials.flash')

                {{ $slot }}
            </main>
        </div>
    </div>
</x-shop::layouts>
