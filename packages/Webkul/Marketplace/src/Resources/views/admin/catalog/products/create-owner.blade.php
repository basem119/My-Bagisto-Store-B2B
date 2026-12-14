{{--
    Injected into Bagisto's own "Create Product" dialog
    (event `bagisto.admin.catalog.products.create_form.general.controls.after`).
    The field is submitted with Bagisto's create request and applied by
    AssignProductOwnershipOnCreate.
--}}
@php
    $mkOperatorVendor = app(\Webkul\Marketplace\Services\ProductOwnershipService::class)
        ->operatorVendorFor(auth()->guard('admin')->user());
@endphp

@if ($mkOperatorVendor)
    <p class="mb-4 text-sm text-gray-600 dark:text-gray-300" v-pre>
        @lang('marketplace::app.admin.ownership.create-owned-by', ['vendor' => $mkOperatorVendor->name])
    </p>
@elseif (bouncer()->hasPermission('marketplace.vendor_products.update'))
    @php
        $mkPlatform = app(\Webkul\Marketplace\Services\ProductOwnershipService::class)->platformVendor();
        $mkVendors = \Webkul\Marketplace\Models\Vendor::query()
            ->where('type', 'regular')
            ->whereIn('status', ['active', 'pending'])
            ->orderBy('name')
            ->get();
    @endphp

    <x-admin::form.control-group>
        <x-admin::form.control-group.label class="required">
            @lang('marketplace::app.admin.ownership.owner')
        </x-admin::form.control-group.label>

        <x-admin::form.control-group.control
            type="select"
            name="marketplace_owner_vendor_id"
            rules="required"
            :value="$mkPlatform->id"
            :label="trans('marketplace::app.admin.ownership.owner')"
        >
            <option value="{{ $mkPlatform->id }}" v-pre>
                @lang('marketplace::app.admin.ownership.platform-option', ['name' => $mkPlatform->name])
            </option>

            @foreach ($mkVendors as $mkVendor)
                <option value="{{ $mkVendor->id }}" v-pre>
                    {{ $mkVendor->name }} ({{ $mkVendor->status->label() }})
                </option>
            @endforeach
        </x-admin::form.control-group.control>

        <x-admin::form.control-group.error control-name="marketplace_owner_vendor_id" />

        <p class="mt-1 text-xs text-gray-500">@lang('marketplace::app.admin.ownership.create-hint')</p>
    </x-admin::form.control-group>
@endif
