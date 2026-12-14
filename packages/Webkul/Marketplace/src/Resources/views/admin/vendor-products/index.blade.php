<x-admin::layouts>
    <x-slot:title>
        @lang('marketplace::app.admin.vendor-products.index.title')
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="text-xl font-bold text-gray-800 dark:text-white">
            @lang('marketplace::app.admin.vendor-products.index.title')
        </p>

        @if (bouncer()->hasPermission('catalog.products'))
            <a href="{{ route('admin.catalog.products.index') }}" class="primary-button">
                @lang('marketplace::app.admin.vendor-products.index.console-btn')
            </a>
        @endif
    </div>

    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        @lang('marketplace::app.admin.vendor-products.index.info')
    </p>

    @if ($manualReview->isNotEmpty())
        <div class="mt-4 rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">
            <p class="mb-1 font-semibold">@lang('marketplace::app.admin.vendor-products.index.manual-review', ['count' => $manualReview->count()])</p>

            <ul class="list-disc ltr:pl-5 rtl:pr-5">
                @foreach ($manualReview as $entry)
                    <li>
                        <a href="{{ route('admin.catalog.products.edit', $entry->product_id) }}" class="underline">#{{ $entry->product_id }}</a>:
                        {{ $entry->reason }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" class="mt-4 flex items-end gap-3">
        <select name="vendor_id" class="rounded-md border px-3 py-2 text-sm text-gray-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <option value="">@lang('marketplace::app.admin.vendor-products.index.all-owners')</option>

            @foreach ($vendors as $vendor)
                <option value="{{ $vendor->id }}" @selected((string) request('vendor_id') === (string) $vendor->id)>
                    {{ $vendor->isSystem() ? trans('marketplace::app.admin.ownership.platform-option', ['name' => $vendor->name]) : $vendor->name }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="secondary-button">@lang('marketplace::app.admin.vendor-products.index.filter-btn')</button>
    </form>

    <div class="box-shadow mt-4 overflow-auto rounded bg-white dark:bg-gray-900">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
            <thead>
                <tr>
                    <th class="border-b p-3">@lang('marketplace::app.admin.vendor-products.index.product')</th>
                    <th class="border-b p-3">@lang('marketplace::app.admin.vendor-products.index.sku')</th>
                    <th class="border-b p-3">@lang('marketplace::app.admin.vendor-products.index.type')</th>
                    <th class="border-b p-3">@lang('marketplace::app.admin.ownership.owner')</th>
                    <th class="border-b p-3">@lang('marketplace::app.admin.ownership.listing')</th>
                    <th class="border-b p-3">@lang('marketplace::app.admin.vendor-products.index.updated')</th>
                    <th class="border-b p-3"></th>
                </tr>
            </thead>

            <tbody>
                @forelse ($ownerships as $ownership)
                    <tr>
                        <td class="border-b p-3">{{ $ownership->product?->name ?? '—' }}</td>
                        <td class="border-b p-3">{{ $ownership->product?->sku }}</td>
                        <td class="border-b p-3">{{ $ownership->product?->type }}</td>
                        <td class="border-b p-3">
                            {{ $ownership->vendor?->name }}

                            <span class="{{ $ownership->vendor?->isSystem() ? 'label-info' : 'label-active' }} ltr:ml-1 rtl:mr-1">
                                {{ $ownership->vendor?->isSystem() ? trans('marketplace::app.admin.ownership.platform') : trans('marketplace::app.admin.ownership.vendor') }}
                            </span>
                        </td>
                        <td class="border-b p-3">@lang('marketplace::app.listing-status.'.$ownership->status->value)</td>
                        <td class="border-b p-3">{{ $ownership->updated_at }}</td>
                        <td class="border-b p-3">
                            @if (bouncer()->hasPermission('catalog.products.edit'))
                                <a href="{{ route('admin.catalog.products.edit', $ownership->product_id) }}" class="text-blue-600">
                                    @lang('marketplace::app.admin.vendor-products.index.edit-btn')
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="border-b p-3" colspan="7">@lang('marketplace::app.admin.vendor-products.index.empty')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $ownerships->links() }}
    </div>
</x-admin::layouts>
