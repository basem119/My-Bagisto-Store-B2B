<x-marketplace::vendor.layout :vendor="$vendor" active="dashboard" :title="trans('marketplace::app.vendor.dashboard.title')">
    <div class="bh-row bh-row--between">
        <div class="bh-field" style="gap: 4px">
            <h1 class="bh-h1">@lang('marketplace::app.vendor.dashboard.welcome', ['vendor' => $vendor->name])</h1>
            <span class="bh-muted">@lang('marketplace::app.vendor.dashboard.subtitle')</span>
        </div>

        <a href="{{ route('marketplace.vendor.products.index', $vendor->slug) }}" class="bh-btn bh-btn--primary">
            @lang('marketplace::app.vendor.dashboard.products-btn')
        </a>
    </div>

    <div class="bh-stats">
        <div class="bh-card bh-stat">
            <span class="bh-stat__label">@lang('marketplace::app.vendor.dashboard.status')</span>
            <span class="bh-stat__value">@lang('marketplace::app.vendor-status.'.$vendor->status->value)</span>
        </div>

        <div class="bh-card bh-stat">
            <span class="bh-stat__label">@lang('marketplace::app.vendor.dashboard.your-role')</span>
            <span class="bh-stat__value">@lang('marketplace::app.vendor-role.'.$currentRoleKey)</span>
        </div>

        <div class="bh-card bh-stat">
            <span class="bh-stat__label">@lang('marketplace::app.vendor.dashboard.team-members')</span>
            <span class="bh-stat__value">{{ $memberCount }}</span>
        </div>

        <div class="bh-card bh-stat">
            <span class="bh-stat__label">@lang('marketplace::app.vendor.dashboard.products-listed')</span>
            <span class="bh-stat__value">{{ $productCount }}</span>
        </div>
    </div>

    <section class="bh-card bh-card--pad bh-field" style="gap: 14px">
        <h2 class="bh-h2">@lang('marketplace::app.vendor.dashboard.next-steps')</h2>

        <div class="bh-row">
            <a href="{{ route('marketplace.vendor.orders.index', $vendor->slug) }}" class="bh-btn bh-btn--outline">@lang('marketplace::app.vendor.nav.orders')</a>
            <a href="{{ route('marketplace.vendor.profile.edit', $vendor->slug) }}" class="bh-btn bh-btn--outline">@lang('marketplace::app.vendor.nav.profile')</a>
            <a href="{{ route('marketplace.vendor.team.index', $vendor->slug) }}" class="bh-btn bh-btn--outline">@lang('marketplace::app.vendor.nav.team')</a>
        </div>
    </section>
</x-marketplace::vendor.layout>
