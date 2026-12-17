<x-marketplace::vendor.layout :vendor="$vendor" active="orders" :title="trans('marketplace::app.vendor.orders.detail-title').' #'.$order->increment_id">
    <div class="bh-row bh-row--between">
        <div class="bh-row">
            <h1 class="bh-h1">@lang('marketplace::app.vendor.orders.detail-title') #{{ $order->increment_id }}</h1>
            @include('marketplace::vendor.orders.status-badge', ['status' => $order->status])
        </div>

        <a href="{{ route('marketplace.vendor.orders.index', $vendor->slug) }}" class="bh-btn bh-btn--outline">
            @lang('marketplace::app.vendor.orders.back-btn')
        </a>
    </div>

    <div class="bh-stats">
        <div class="bh-card bh-card--pad bh-field">
            <h2 class="bh-h2" style="font-size: 17px">@lang('marketplace::app.vendor.orders.order-status')</h2>
            <span>@include('marketplace::vendor.orders.status-badge', ['status' => $order->status])</span>
            <span class="bh-muted">{{ core()->formatDate($order->created_at, 'd M Y, H:i') }}</span>
        </div>

        <div class="bh-card bh-card--pad bh-field" style="gap: 2px" data-vendor-order-payment>
            <h2 class="bh-h2" style="font-size: 17px; margin-bottom: 6px">@lang('marketplace::app.payment-plan.payment-method')</h2>
            <span style="font-weight: 600">{{ $order->payment?->method_title ?: core()->getConfigData('sales.payment_methods.'.$order->payment?->method.'.title') }}</span>

            @include('marketplace::payment-plan.summary', ['order' => $order, 'showInstallments' => false])

            @if (\Webkul\Marketplace\Models\PaymentPlan::query()->where('order_id', $order->id)->exists())
                <span class="bh-muted">@lang('marketplace::app.payment-plan.vendor-note')</span>
            @endif
        </div>

        @if ($order->shipping_address)
            <div class="bh-card bh-card--pad bh-field" style="gap: 2px">
                <h2 class="bh-h2" style="font-size: 17px; margin-bottom: 6px">@lang('marketplace::app.vendor.orders.shipping-address')</h2>
                <span style="font-weight: 600">{{ $order->shipping_address->first_name }} {{ $order->shipping_address->last_name }}</span>
                @foreach (array_filter(preg_split('/\r?\n/', (string) $order->shipping_address->address)) as $addressLine)
                    <span>{{ $addressLine }}</span>
                @endforeach
                <span>{{ $order->shipping_address->city }}, {{ $order->shipping_address->state }} {{ $order->shipping_address->postcode }}</span>
                <span>{{ $order->shipping_address->country }}</span>
                @if ($order->shipping_address->phone)
                    <span dir="ltr" style="text-align: start">{{ $order->shipping_address->phone }}</span>
                @endif
            </div>
        @endif
    </div>

    <section class="bh-field" style="gap: 12px">
        <h2 class="bh-h2">@lang('marketplace::app.vendor.orders.your-items')</h2>

        <div class="bh-table-wrap">
            <table class="bh-table" style="min-width: 720px">
                <thead>
                    <tr>
                        <th scope="col">@lang('marketplace::app.vendor.orders.item-name')</th>
                        <th scope="col">@lang('marketplace::app.vendor.orders.item-sku')</th>
                        <th scope="col">@lang('marketplace::app.vendor.orders.vendor-price')</th>
                        <th scope="col">@lang('marketplace::app.vendor.orders.qty-ordered')</th>
                        <th scope="col">@lang('marketplace::app.vendor.orders.qty-shipped')</th>
                        <th scope="col">@lang('marketplace::app.vendor.orders.qty-to-ship')</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <th scope="row">{{ $item->name }}</th>
                            <td>{{ $item->additional['marketplace']['vendor_sku'] ?? $item->sku }}</td>
                            <td>{{ core()->formatBasePrice($item->additional['marketplace']['vendor_price'] ?? $item->base_price) }}</td>
                            <td>{{ (int) $item->qty_ordered }}</td>
                            <td>{{ (int) $item->qty_shipped }}</td>
                            <td>{{ (int) $item->qty_to_ship }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="bh-alert bh-alert--info">@lang('marketplace::app.vendor.orders.fulfillment-deferred')</div>
</x-marketplace::vendor.layout>
