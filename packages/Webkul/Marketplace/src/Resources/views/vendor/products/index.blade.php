<x-marketplace::vendor.layout :vendor="$vendor" active="products" :title="trans('marketplace::app.vendor.products.title')">
    <div class="bh-row bh-row--between">
        <h1 class="bh-h1">@lang('marketplace::app.vendor.products.title')</h1>

        <a href="{{ route('admin.catalog.products.index') }}" class="bh-btn bh-btn--primary" target="_blank" rel="noopener">
            @lang('marketplace::app.vendor.products.console-btn')
        </a>
    </div>

    <div class="bh-card bh-card--pad bh-field" style="gap: 8px">
        <p class="bh-muted" style="margin: 0">@lang('marketplace::app.vendor.products.console-info')</p>

        @if ($operators->isEmpty())
            <div class="bh-alert bh-alert--warn">@lang('marketplace::app.vendor.products.no-console-account')</div>
        @else
            <p style="margin: 0">
                <strong>@lang('marketplace::app.vendor.products.console-accounts'):</strong>
                <span dir="ltr">{{ $operators->map(fn ($operator) => $operator->admin?->email)->filter()->implode(', ') }}</span>
            </p>
        @endif
    </div>

    <div class="bh-table-wrap">
        <table class="bh-table" style="min-width: 820px">
            <thead>
                <tr>
                    <th scope="col">@lang('marketplace::app.vendor.products.product')</th>
                    <th scope="col">@lang('marketplace::app.vendor.products.sku')</th>
                    <th scope="col">@lang('marketplace::app.vendor.products.type')</th>
                    <th scope="col">@lang('marketplace::app.vendor.products.price')</th>
                    <th scope="col">@lang('marketplace::app.vendor.products.stock')</th>
                    <th scope="col">@lang('marketplace::app.vendor.products.enabled')</th>
                    <th scope="col">@lang('marketplace::app.vendor.products.listing')</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($ownerships as $ownership)
                    @php($product = $ownership->product)

                    <tr>
                        <th scope="row">{{ $product?->name ?? $product?->sku }}</th>
                        <td>{{ $product?->sku }}</td>
                        <td>{{ $product?->type }}</td>
                        <td>{!! $product?->getTypeInstance()->getPriceHtml() !!}</td>
                        <td>{{ $product?->getTypeInstance()->totalQuantity() }}</td>
                        <td>
                            <span class="bh-badge bh-badge--{{ $product?->status ? 'yes' : 'no' }}">
                                {{ $product?->status ? __('marketplace::app.common.yes') : __('marketplace::app.common.no') }}
                            </span>
                        </td>
                        <td>
                            <span class="bh-badge bh-badge--{{ $ownership->status->value === 'active' ? 'listed' : $ownership->status->value }}">
                                @lang('marketplace::app.listing-status.'.$ownership->status->value)
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="bh-empty">@lang('marketplace::app.vendor.products.empty')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bh-pagination">
        {{ $ownerships->links() }}
    </div>
</x-marketplace::vendor.layout>
