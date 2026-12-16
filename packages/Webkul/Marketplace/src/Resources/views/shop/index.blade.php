@php
    $vendorFilter = request('vendor_id') ? $products->first()?->vendor_name : null;
@endphp

<x-shop::layouts>
    <x-slot:title>
        @lang('marketplace::app.shop.index.title')
    </x-slot>

    <div class="bh-page">
        <div class="bh-container">
            <nav class="bh-crumbs" aria-label="@lang('marketplace::app.shop.breadcrumb')">
                <a href="{{ route('shop.home.index') }}">@lang('marketplace::app.shop.home')</a>
                <span aria-hidden="true">/</span>
                <span>@lang('marketplace::app.shop.index.title')</span>
            </nav>

            <div class="bh-row bh-row--between">
                <div class="bh-field" style="gap: 4px">
                    <h1 class="bh-h1">@lang('marketplace::app.shop.index.title')</h1>

                    <span class="bh-muted">
                        @lang('marketplace::app.shop.index.count', ['count' => $products->total()])
                    </span>
                </div>

                <form method="GET" class="bh-search" role="search">
                    @if (request('vendor_id'))
                        <input type="hidden" name="vendor_id" value="{{ request('vendor_id') }}">
                    @endif

                    @if (request('category_id'))
                        <input type="hidden" name="category_id" value="{{ request('category_id') }}">
                    @endif

                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>

                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="@lang('marketplace::app.shop.index.search-placeholder')"
                        aria-label="@lang('marketplace::app.shop.index.search-placeholder')"
                    >

                    <button type="submit" class="bh-btn bh-btn--navy" style="min-height: 36px; padding: 0 14px">
                        @lang('marketplace::app.shop.index.search-btn')
                    </button>
                </form>
            </div>

            @if ($vendorFilter)
                <div class="bh-row">
                    <span class="bh-badge">@lang('marketplace::app.shop.index.vendor-filter', ['vendor' => $vendorFilter])</span>
                    <a href="{{ route('marketplace.shop.index', request()->except(['vendor_id', 'page'])) }}" class="bh-small">
                        @lang('marketplace::app.shop.index.clear-filter')
                    </a>
                </div>
            @endif

            @include('marketplace::partials.flash')

            @if ($products->isEmpty())
                <div class="bh-card bh-empty">@lang('marketplace::app.shop.index.empty')</div>
            @else
                <div class="bh-grid">
                    @foreach ($products as $row)
                        @php
                            $product = $row->product;
                            $productUrl = route('marketplace.shop.products.show', $row->url_key);
                            $image = $product ? product_image()->getProductBaseImage($product) : null;
                        @endphp

                        <article class="bh-card bh-product-card">
                            <a href="{{ $productUrl }}" class="bh-product-card__image bh-plain" tabindex="-1" aria-hidden="true">
                                <img
                                    src="{{ $image['medium_image_url'] ?? bagisto_asset('images/medium-product-placeholder.webp', 'shop') }}"
                                    alt=""
                                    loading="lazy"
                                >
                            </a>

                            <div class="bh-product-card__body">
                                <span class="bh-product-card__vendor">
                                    @lang('marketplace::app.shop.index.sold-by-label')
                                    <a href="{{ route('marketplace.shop.index', ['vendor_id' => $row->vendor_id]) }}">{{ $row->vendor_name }}</a>
                                </span>

                                <a href="{{ $productUrl }}" class="bh-product-card__name">{{ $row->name }}</a>

                                @if ($product)
                                    {{-- Bagisto's own price rendering: base/customer-group/catalog-rule price. --}}
                                    <div class="bh-price">{!! $product->getTypeInstance()->getPriceHtml() !!}</div>
                                @endif

                                <div class="bh-product-card__actions">
                                    @if (! $product || ! $product->getTypeInstance()->isSaleable())
                                        <span class="bh-badge bh-badge--no">@lang('marketplace::app.shop.show.out-of-stock')</span>
                                    @elseif ($product->type === 'simple')
                                        <form method="POST" action="{{ route('marketplace.shop.cart.add') }}">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="quantity" value="1">

                                            <button type="submit" class="bh-btn bh-btn--primary bh-btn--block">
                                                @lang('marketplace::app.shop.show.add-to-cart-btn')
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ $productUrl }}" class="bh-btn bh-btn--outline bh-btn--block">
                                            @lang('marketplace::app.shop.show.choose-options-btn')
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="bh-pagination">
                {{ $products->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</x-shop::layouts>
