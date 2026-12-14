<x-admin::layouts>
    <x-slot:title>
        @lang('marketplace::app.admin.vendors.view.title')
    </x-slot>

    <p class="mb-4 text-xl font-bold text-gray-800 dark:text-white">{{ $vendor->name }}</p>

    <dl class="mb-6 grid grid-cols-2 gap-4">
        <dt class="font-medium">Status</dt>
        <dd>{{ $vendor->status->label() }}</dd>

        <dt class="font-medium">Email</dt>
        <dd>{{ $vendor->email }}</dd>

        <dt class="font-medium">Phone</dt>
        <dd>{{ $vendor->phone }}</dd>
    </dl>

    @if ($vendor->isSystem())
        <p class="mb-6 rounded border border-dashed border-gray-300 p-3 text-sm text-gray-600 dark:text-gray-300">@lang('marketplace::app.admin.vendors.view.platform-info')</p>
    @endif

    @if (! $vendor->isSystem() && bouncer()->hasPermission('marketplace.vendors.commission'))
        <form method="POST" action="{{ route('marketplace.admin.vendors.commission', $vendor->id) }}" class="mb-8 flex max-w-xl items-end gap-3">
            @csrf
            <x-admin::form.control-group class="flex-1">
                <x-admin::form.control-group.label for="commission_rate">
                    @lang('marketplace::app.admin.vendors.view.commission-rate')
                </x-admin::form.control-group.label>

                <x-admin::form.control-group.control
                    type="text"
                    id="commission_rate"
                    name="commission_rate"
                    :value="old('commission_rate', $vendor->commission_rate)"
                    :placeholder="trans('marketplace::app.admin.vendors.view.use-default-rate')"
                />

                <x-admin::form.control-group.error control-name="commission_rate" />
            </x-admin::form.control-group>

            <button type="submit" class="primary-button">@lang('marketplace::app.admin.vendors.view.save-commission-rate')</button>
        </form>
    @endif

    <div class="mb-8 flex gap-4" @if ($vendor->isSystem()) hidden @endif>
        @if ($vendor->status->canTransitionTo(\Webkul\Marketplace\Enums\VendorStatus::ACTIVE) && $vendor->status->value === 'pending')
            <form method="POST" action="{{ route('marketplace.admin.vendors.approve', $vendor->id) }}">
                @csrf
                <button type="submit" class="primary-button">@lang('marketplace::app.admin.vendors.view.approve-btn')</button>
            </form>
        @endif

        @if ($vendor->status->value === 'pending')
            <form method="POST" action="{{ route('marketplace.admin.vendors.reject', $vendor->id) }}">
                @csrf
                <button type="submit" class="secondary-button">@lang('marketplace::app.admin.vendors.view.reject-btn')</button>
            </form>
        @endif

        @if ($vendor->status->value === 'active')
            <form method="POST" action="{{ route('marketplace.admin.vendors.suspend', $vendor->id) }}">
                @csrf
                <button type="submit" class="secondary-button">@lang('marketplace::app.admin.vendors.view.suspend-btn')</button>
            </form>
        @endif

        @if (in_array($vendor->status->value, ['suspended', 'inactive']))
            <form method="POST" action="{{ route('marketplace.admin.vendors.reactivate', $vendor->id) }}">
                @csrf
                <button type="submit" class="primary-button">@lang('marketplace::app.admin.vendors.view.reactivate-btn')</button>
            </form>
        @endif
    </div>

    <p class="mb-2 text-lg font-medium">@lang('marketplace::app.admin.vendors.view.products-title')</p>

    <p class="mb-6 text-sm text-gray-600 dark:text-gray-300">
        @lang('marketplace::app.admin.vendors.view.owned-products', ['count' => $ownedProductCount])

        <a href="{{ route('marketplace.admin.vendor-products.index', ['vendor_id' => $vendor->id]) }}" class="text-blue-600 ltr:ml-2 rtl:mr-2">
            @lang('marketplace::app.admin.vendors.view.view-products')
        </a>
    </p>

    @unless ($vendor->isSystem())
        <p class="mb-2 text-lg font-medium">@lang('marketplace::app.admin.vendors.view.operators-title')</p>

        <p class="mb-3 text-sm text-gray-600 dark:text-gray-300">@lang('marketplace::app.admin.vendors.view.operators-info')</p>

        <table class="mb-4 w-full text-left">
            <thead>
                <tr>
                    <th class="border-b p-2">@lang('marketplace::app.admin.vendors.view.operator-name')</th>
                    <th class="border-b p-2">@lang('marketplace::app.admin.vendors.view.operator-email')</th>
                    <th class="border-b p-2">@lang('marketplace::app.admin.vendors.view.operator-status')</th>
                    <th class="border-b p-2"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($operators as $operator)
                    <tr>
                        <td class="border-b p-2">{{ $operator->admin?->name }}</td>
                        <td class="border-b p-2">{{ $operator->admin?->email }}</td>
                        <td class="border-b p-2">{{ $operator->admin?->status ? trans('marketplace::app.common.enabled') : trans('marketplace::app.common.disabled') }}</td>
                        <td class="border-b p-2">
                            @if (bouncer()->hasPermission('marketplace.vendors.operators'))
                                <form method="POST" action="{{ route('marketplace.admin.vendors.operators.destroy', [$vendor->id, $operator->admin_id]) }}" onsubmit="return confirm('{{ trans('marketplace::app.admin.vendors.view.unlink-confirm') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600">@lang('marketplace::app.admin.vendors.view.unlink-btn')</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="border-b p-2" colspan="4">@lang('marketplace::app.admin.vendors.view.no-operators')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if (bouncer()->hasPermission('marketplace.vendors.operators'))
            <form method="POST" action="{{ route('marketplace.admin.vendors.operators.store', $vendor->id) }}" class="mb-8 flex max-w-xl items-end gap-3">
                @csrf

                <x-admin::form.control-group class="!mb-0 flex-1">
                    <x-admin::form.control-group.label for="operator_email">
                        @lang('marketplace::app.admin.vendors.view.operator-email')
                    </x-admin::form.control-group.label>

                    <x-admin::form.control-group.control
                        type="email"
                        id="operator_email"
                        name="email"
                        :value="old('email')"
                        :placeholder="trans('marketplace::app.admin.vendors.view.operator-email-placeholder')"
                    />

                    <x-admin::form.control-group.error control-name="email" />
                </x-admin::form.control-group>

                <button type="submit" class="primary-button">@lang('marketplace::app.admin.vendors.view.link-btn')</button>
            </form>
        @endif
    @endunless

    <p class="mb-2 text-lg font-medium">Team Members</p>
    <table class="mb-8 w-full text-left">
        <thead>
            <tr>
                <th class="border-b p-2">Customer</th>
                <th class="border-b p-2">Role</th>
                <th class="border-b p-2">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($members as $member)
                <tr>
                    <td class="border-b p-2">{{ $member->customer?->name }}</td>
                    <td class="border-b p-2">{{ $member->role->label() }}</td>
                    <td class="border-b p-2">{{ $member->status->value }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="mb-2 text-lg font-medium">Status History</p>
    <table class="w-full text-left">
        <thead>
            <tr>
                <th class="border-b p-2">From</th>
                <th class="border-b p-2">To</th>
                <th class="border-b p-2">Note</th>
                <th class="border-b p-2">When</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($statusHistories as $history)
                <tr>
                    <td class="border-b p-2">{{ $history->from_status ?? '—' }}</td>
                    <td class="border-b p-2">{{ $history->to_status }}</td>
                    <td class="border-b p-2">{{ $history->note }}</td>
                    <td class="border-b p-2">{{ $history->created_at }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-admin::layouts>
