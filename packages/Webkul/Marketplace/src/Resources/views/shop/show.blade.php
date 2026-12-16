@php
    $gallery = product_image()->getGalleryImages($product);
    $mainImage = $gallery[0]['large_image_url'] ?? bagisto_asset('images/large-product-placeholder.webp', 'shop');
    $vendor = $ownership?->vendor;
    $isSaleable = $product->getTypeInstance()->isSaleable();
    $firstCategory = $product->categories->first();
@endphp

<x-shop::layouts>
    <x-slot:title>
        {{ $product->name }}
    </x-slot>

    <div class="bh-page">
        <div class="bh-container" style="gap: 28px">
            <nav class="bh-crumbs" aria-label="@lang('marketplace::app.shop.breadcrumb')">
                <a href="{{ route('shop.home.index') }}">@lang('marketplace::app.shop.home')</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('marketplace.shop.index') }}">@lang('marketplace::app.shop.index.title')</a>
                @if ($firstCategory)
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('marketplace.shop.index', ['category_id' => $firstCategory->id]) }}">{{ $firstCategory->name }}</a>
                @endif
                <span aria-hidden="true">/</span>
                <span>{{ $product->name }}</span>
            </nav>

            @include('marketplace::partials.flash')

            <div class="bh-product">
                <div class="bh-product__gallery">
                    <div class="bh-product__main-image">
                        <img src="{{ $mainImage }}" alt="{{ $product->name }}">
                    </div>

                    @if (count($gallery) > 1)
                        <div class="bh-product__thumbs">
                            @foreach (array_slice($gallery, 1, 4) as $image)
                                <img src="{{ $image['medium_image_url'] }}" alt="{{ $product->name }}" loading="lazy">
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="bh-product__info">
                    @if ($vendor)
                        <a href="{{ route('marketplace.shop.index', ['vendor_id' => $vendor->id]) }}" class="bh-vendor-chip">
                            <span class="bh-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($vendor->name, 0, 2)) }}</span>
                            @lang('marketplace::app.shop.show.sold-by', ['vendor' => $vendor->name])
                        </a>
                    @endif

                    <h1 class="bh-h1">{{ $product->name }}</h1>

                    {{-- Bagisto's authoritative price (customer group, catalog rules, configurable "as low as"). --}}
                    <div class="bh-price bh-price--lg">
                        {!! $product->getTypeInstance()->getPriceHtml() !!}
                    </div>

                    @if (! $isSaleable)
                        <div class="bh-alert bh-alert--error">@lang('marketplace::app.shop.show.out-of-stock')</div>
                    @elseif ($product->type === 'configurable')
                        {{-- Variant selection and add-to-cart use Bagisto's own configurable product page. --}}
                        <a href="{{ route('shop.product_or_category.index', $product->url_key) }}" class="bh-btn bh-btn--primary" style="align-self: flex-start">
                            @lang('marketplace::app.shop.show.choose-options-btn')
                        </a>
                    @else
                        <form method="POST" action="{{ route('marketplace.shop.cart.add') }}" class="bh-row">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            <label class="bh-qty">
                                <span class="bh-sr-only">@lang('marketplace::app.shop.show.quantity')</span>
                                <input
                                    type="number"
                                    name="quantity"
                                    value="1"
                                    min="1"
                                    inputmode="numeric"
                                    aria-label="@lang('marketplace::app.shop.show.quantity')"
                                >
                            </label>

                            <button type="submit" class="bh-btn bh-btn--primary" style="flex: 1 1 220px; min-height: 48px; font-size: 17px">
                                @lang('marketplace::app.shop.show.add-to-cart-btn')
                            </button>
                        </form>
                    @endif

                    <div class="bh-field" style="gap: 10px">
                        <h2 class="bh-h2" style="font-size: 18px">@lang('marketplace::app.shop.show.details')</h2>

                        <div class="bh-table-wrap">
                            <table class="bh-table">
                                <tbody>
                                    <tr>
                                        <th scope="row" style="width: 40%">@lang('marketplace::app.shop.show.sku')</th>
                                        <td>{{ $product->sku }}</td>
                                    </tr>

                                    @if ($product->categories->isNotEmpty())
                                        <tr>
                                            <th scope="row">@lang('marketplace::app.shop.show.categories')</th>
                                            <td>{{ $product->categories->pluck('name')->implode(app()->getLocale() === 'ar' ? '، ' : ', ') }}</td>
                                        </tr>
                                    @endif

                                    @if ($vendor)
                                        <tr>
                                            <th scope="row">@lang('marketplace::app.shop.show.vendor')</th>
                                            <td>{{ $vendor->name }}</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($product->description)
                        <div class="bh-field" style="gap: 10px">
                            <h2 class="bh-h2" style="font-size: 18px">@lang('marketplace::app.shop.show.description')</h2>
                            <div class="bh-prose">{!! $product->description !!}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-shop::layouts>
