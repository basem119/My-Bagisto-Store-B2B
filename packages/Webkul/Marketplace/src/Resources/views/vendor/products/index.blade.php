<x-shop::layouts.account>
    <x-slot:title>
        @lang('marketplace::app.vendor.products.title')
    </x-slot>

    <div class="mx-4 flex-auto max-md:mx-6 max-sm:mx-4">
        <div class="mb-6 flex items-center justify-between gap-4 max-sm:flex-wrap">
            <h2 class="text-2xl font-medium max-sm:text-base">@lang('marketplace::app.vendor.products.title')</h2>

            <a href="{{ route('admin.catalog.products.index') }}" class="primary-button" target="_blank" rel="noopener">
                @lang('marketplace::app.vendor.products.console-btn')
            </a>
        </div>

        <div class="mb-6 rounded-xl border border-zinc-200 p-4 text-sm text-zinc-600">
            <p class="mb-2">@lang('marketplace::app.vendor.products.console-info')</p>

            @if ($operators->isEmpty())
                <p class="font-medium text-amber-700">@lang('marketplace::app.vendor.products.no-console-account')</p>
            @else
                <p>
                    @lang('marketplace::app.vendor.products.console-accounts'):
                    {{ $operators->map(fn ($operator) => $operator->admin?->email)->filter()->implode(', ') }}
                </p>
            @endif
        </div>

        <table class="mb-8 w-full text-left">
            <thead>
                <tr>
                    <th class="border-b p-2">@lang('marketplace::app.vendor.products.product')</th>
                    <th class="border-b p-2">@lang('marketplace::app.vendor.products.sku')</th>
                    <th class="border-b p-2">@lang('marketplace::app.vendor.products.type')</th>
                    <th class="border-b p-2">@lang('marketplace::app.vendor.products.price')</th>
                    <th class="border-b p-2">@lang('marketplace::app.vendor.products.stock')</th>
                    <th class="border-b p-2">@lang('marketplace::app.vendor.products.enabled')</th>
                    <th class="border-b p-2">@lang('marketplace::app.vendor.products.listing')</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($ownerships as $ownership)
                    @php($product = $ownership->product)

                    <tr>
                        <td class="border-b p-2">{{ $product?->name ?? $product?->sku }}</td>
                        <td class="border-b p-2">{{ $product?->sku }}</td>
                        <td class="border-b p-2">{{ $product?->type }}</td>
                        <td class="border-b p-2">{!! $product?->getTypeInstance()->getPriceHtml() !!}</td>
                        <td class="border-b p-2">{{ $product?->getTypeInstance()->totalQuantity() }}</td>
                        <td class="border-b p-2">{{ $product?->status ? __('marketplace::app.common.yes') : __('marketplace::app.common.no') }}</td>
                        <td class="border-b p-2">@lang('marketplace::app.listing-status.'.$ownership->status->value)</td>
                    </tr>
                @empty
                    <tr>
                        <td class="border-b p-2" colspan="7">@lang('marketplace::app.vendor.products.empty')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{ $ownerships->links() }}
    </div>
</x-shop::layouts.account>
