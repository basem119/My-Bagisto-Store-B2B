<x-marketplace::vendor.layout :vendor="$vendor" active="orders" :title="trans('marketplace::app.vendor.orders.title')">
    <h1 class="bh-h1">@lang('marketplace::app.vendor.orders.title')</h1>

    <div class="bh-table-wrap">
        <table class="bh-table" style="min-width: 720px">
            <thead>
                <tr>
                    <th scope="col">@lang('marketplace::app.vendor.orders.order-id')</th>
                    <th scope="col">@lang('marketplace::app.vendor.orders.customer')</th>
                    <th scope="col">@lang('marketplace::app.vendor.orders.status')</th>
                    <th scope="col">@lang('marketplace::app.vendor.orders.your-items')</th>
                    <th scope="col">@lang('marketplace::app.vendor.orders.date')</th>
                    <th scope="col"><span class="bh-sr-only">@lang('marketplace::app.vendor.orders.view-btn')</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <th scope="row">#{{ $order->increment_id }}</th>
                        <td>{{ $order->customer_first_name }} {{ $order->customer_last_name }}</td>
                        <td>@include('marketplace::vendor.orders.status-badge', ['status' => $order->status])</td>
                        <td>{{ $order->vendor_item_count }}</td>
                        <td>{{ core()->formatDate($order->created_at, 'd M Y') }}</td>
                        <td>
                            <a href="{{ route('marketplace.vendor.orders.show', [$vendor->slug, $order->id]) }}" class="bh-btn bh-btn--outline" style="min-height: 36px">
                                @lang('marketplace::app.vendor.orders.view-btn')
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="bh-empty">@lang('marketplace::app.vendor.orders.empty')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bh-pagination">
        {{ $orders->appends(request()->query())->links() }}
    </div>
</x-marketplace::vendor.layout>
