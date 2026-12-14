<x-shop::layouts>
    <x-slot:title>
        @lang('marketplace::app.shop.index.title')
    </x-slot>

    <div class="container mx-auto px-4 py-8">
        <h1 class="mb-6 text-2xl font-medium">@lang('marketplace::app.shop.index.title')</h1>

        <form method="GET" class="mb-6 flex gap-4">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="@lang('marketplace::app.shop.index.search-placeholder')"
                class="rounded-lg border border-zinc-200 px-4 py-2"
            >

            <button type="submit" class="secondary-button">@lang('marketplace::app.shop.index.search-btn')</button>
        </form>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            @forelse ($products as $row)
                <a
                    href="{{ route('marketplace.shop.products.show', $row->url_key) }}"
                    class="block rounded-xl border border-zinc-200 p-4 hover:shadow"
                >
                    <p class="font-medium">{{ $row->name }}</p>

                    @if ($row->product)
                        {{-- Bagisto's own price rendering: base/customer-group/catalog-rule price. --}}
                        <div class="mt-1 text-zinc-700">
                            {!! $row->product->getTypeInstance()->getPriceHtml() !!}
                        </div>
                    @endif

                    <p class="mt-2 text-sm text-zinc-500">
                        @lang('marketplace::app.shop.index.sold-by', ['vendor' => $row->vendor_name])
                    </p>
                </a>
            @empty
                <p>@lang('marketplace::app.shop.index.empty')</p>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $products->appends(request()->query())->links() }}
        </div>
    </div>
</x-shop::layouts>
