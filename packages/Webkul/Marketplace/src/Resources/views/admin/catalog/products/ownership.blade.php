{{--
    Injected above Bagisto's product edit form (event `bagisto.admin.catalog.product.edit.before`),
    outside the product <form>, so it posts to its own route.
--}}
@php
    $ownershipService = app(\Webkul\Marketplace\Services\ProductOwnershipService::class);
    $mkOperatorVendor = $ownershipService->operatorVendorFor(auth()->guard('admin')->user());
    $mkOwnership = $ownershipService->ownershipFor($product->id);
    $mkIsVariant = (bool) $product->parent_id;
    $mkCanEdit = ! $mkIsVariant && bouncer()->hasPermission('marketplace.vendor_products.update');
    $mkCanChangeOwner = $mkCanEdit && ! $mkOperatorVendor;
    $mkVendors = $mkCanChangeOwner
        ? \Webkul\Marketplace\Models\Vendor::query()
            ->where(fn ($query) => $query->where('type', 'system')->orWhereIn('status', ['active', 'pending', 'suspended', 'inactive']))
            ->orderByDesc('type')
            ->orderBy('name')
            ->get()
        : collect();
@endphp

<div class="box-shadow mb-3.5 rounded bg-white p-4 dark:bg-gray-900">
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div>
            <p class="text-base font-semibold text-gray-800 dark:text-white">
                @lang('marketplace::app.admin.ownership.title')
            </p>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                @if ($mkOwnership?->vendor)
                    @lang('marketplace::app.admin.ownership.owned-by')

                    <span class="font-semibold">{{ $mkOwnership->vendor->name }}</span>

                    <span class="{{ $mkOwnership->vendor->isSystem() ? 'label-info' : 'label-active' }} ltr:ml-1 rtl:mr-1">
                        {{ $mkOwnership->vendor->isSystem() ? trans('marketplace::app.admin.ownership.platform') : trans('marketplace::app.admin.ownership.vendor') }}
                    </span>

                    <span class="ltr:ml-2 rtl:mr-2">
                        @lang('marketplace::app.admin.ownership.listing'):
                        <span class="font-semibold">@lang('marketplace::app.listing-status.'.$mkOwnership->status->value)</span>
                    </span>
                @else
                    @lang('marketplace::app.admin.ownership.unowned')
                @endif
            </p>

            @if ($mkIsVariant)
                <p class="mt-1 text-xs text-gray-500">@lang('marketplace::app.admin.ownership.variant-inherits')</p>
            @endif
        </div>

        @if ($mkCanEdit && ($mkCanChangeOwner || $mkOwnership))
            <form
                method="POST"
                action="{{ route('marketplace.admin.products.ownership.update', $product->id) }}"
                class="flex flex-wrap items-end gap-2.5"
            >
                @csrf
                @method('PUT')

                @if ($mkCanChangeOwner)
                    <div>
                        <label for="mk_owner_vendor_id" class="mb-1.5 block text-xs font-medium text-gray-800 dark:text-white">
                            @lang('marketplace::app.admin.ownership.owner')
                        </label>

                        <select
                            id="mk_owner_vendor_id"
                            name="owner_vendor_id"
                            class="rounded-md border px-3 py-2 text-sm text-gray-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                        >
                            @unless ($mkOwnership)
                                <option value="">@lang('marketplace::app.admin.ownership.choose-owner')</option>
                            @endunless

                            @foreach ($mkVendors as $mkVendor)
                                <option value="{{ $mkVendor->id }}" @selected((int) $mkOwnership?->vendor_id === (int) $mkVendor->id)>
                                    {{ $mkVendor->isSystem() ? trans('marketplace::app.admin.ownership.platform-option', ['name' => $mkVendor->name]) : $mkVendor->name.' ('.$mkVendor->status->label().')' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="mk_listing_status" class="mb-1.5 block text-xs font-medium text-gray-800 dark:text-white">
                        @lang('marketplace::app.admin.ownership.listing')
                    </label>

                    <select
                        id="mk_listing_status"
                        name="listing_status"
                        class="rounded-md border px-3 py-2 text-sm text-gray-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                    >
                        @foreach (['active', 'draft', 'inactive'] as $mkStatus)
                            <option value="{{ $mkStatus }}" @selected(($mkOwnership?->status?->value ?? 'active') === $mkStatus)>
                                @lang('marketplace::app.listing-status.'.$mkStatus)
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="secondary-button">
                    @lang('marketplace::app.admin.ownership.save-btn')
                </button>
            </form>
        @endif
    </div>
</div>
