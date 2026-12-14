<x-shop::layouts>
    <x-slot:title>
        {{ $product->name }}
    </x-slot>

    <div class="container mx-auto px-4 py-8">
        @if (session('success'))
            <div class="mb-4 rounded bg-green-50 p-4 text-green-700">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded bg-red-50 p-4 text-red-700">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded bg-red-50 p-4 text-red-700">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-8 grid grid-cols-1 gap-8 md:grid-cols-2">
            <div>
                @forelse ($product->images as $image)
                    <img src="{{ $image->url }}" alt="{{ $product->name }}" class="mb-2 w-full rounded-xl">
                @empty
                    <img src="{{ bagisto_asset('images/large-product-placeholder.webp', 'shop') }}" alt="{{ $product->name }}" class="mb-2 w-full rounded-xl">
                @endforelse
            </div>

            <div>
                <h1 class="mb-2 text-2xl font-medium">{{ $product->name }}</h1>

                @if ($ownership?->vendor)
                    <p class="mb-4 text-sm text-zinc-500">
                        @lang('marketplace::app.shop.show.sold-by', ['vendor' => $ownership->vendor->name])
                    </p>
                @endif

                {{-- Bagisto's authoritative price (customer group, catalog rules, configurable "as low as"). --}}
                <div class="mb-4 text-xl font-medium">
                    {!! $product->getTypeInstance()->getPriceHtml() !!}
                </div>

                <div class="mb-4 text-zinc-700">{!! $product->description !!}</div>

                @if ($product->categories->isNotEmpty())
                    <p class="mb-4 text-sm text-zinc-500">
                        @lang('marketplace::app.shop.show.categories'): {{ $product->categories->pluck('name')->implode(', ') }}
                    </p>
                @endif

                @if (! $product->getTypeInstance()->isSaleable())
                    <p class="mb-4 font-medium text-red-600">@lang('marketplace::app.shop.show.out-of-stock')</p>
                @elseif ($product->type === 'configurable')
                    {{-- Variant selection and add-to-cart use Bagisto's own configurable product page. --}}
                    <a href="{{ route('shop.product_or_category.index', $product->url_key) }}" class="primary-button inline-block">
                        @lang('marketplace::app.shop.show.choose-options-btn')
                    </a>
                @else
                    <form method="POST" action="{{ route('marketplace.shop.cart.add') }}" class="flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <input
                            type="number"
                            name="quantity"
                            value="1"
                            min="1"
                            class="w-20 rounded-lg border border-zinc-200 px-3 py-2"
                            aria-label="@lang('marketplace::app.shop.show.quantity')"
                        >

                        <button type="submit" class="primary-button">@lang('marketplace::app.shop.show.add-to-cart-btn')</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-shop::layouts>
