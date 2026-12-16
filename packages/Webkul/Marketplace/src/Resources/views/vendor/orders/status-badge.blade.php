@php
    $statusKey = 'shop::app.customers.account.orders.status.options.'.str_replace('_', '-', (string) $status);
@endphp

<span class="bh-badge bh-badge--{{ $status }}">{{ \Illuminate\Support\Facades\Lang::has($statusKey) ? __($statusKey) : $status }}</span>
