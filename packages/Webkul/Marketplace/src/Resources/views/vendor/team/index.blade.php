<x-marketplace::vendor.layout :vendor="$vendor" active="team" :title="trans('marketplace::app.vendor.team.title')">
    <h1 class="bh-h1">@lang('marketplace::app.vendor.team.title')</h1>

    <div class="bh-table-wrap">
        <table class="bh-table" style="min-width: 640px">
            <thead>
                <tr>
                    <th scope="col">@lang('marketplace::app.vendor.fields.name')</th>
                    <th scope="col">@lang('marketplace::app.vendor.fields.email')</th>
                    <th scope="col">@lang('marketplace::app.vendor.fields.role')</th>
                    <th scope="col">@lang('marketplace::app.vendor.fields.status')</th>
                    <th scope="col"><span class="bh-sr-only">@lang('marketplace::app.vendor.team.remove-btn')</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($members as $member)
                    <tr>
                        <th scope="row">{{ $member->customer?->name }}</th>
                        <td dir="ltr" style="text-align: start">{{ $member->customer?->email }}</td>
                        <td>@lang('marketplace::app.vendor-role.'.$member->role->value)</td>
                        <td>
                            <span class="bh-badge bh-badge--{{ $member->status->value }}">@lang('marketplace::app.member-status.'.$member->status->value)</span>
                        </td>
                        <td>
                            @if ($member->role->value !== 'owner')
                                <form method="POST" action="{{ route('marketplace.vendor.team.destroy', [$vendor->slug, $member->customer_id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bh-btn bh-btn--danger" style="min-height: 36px">@lang('marketplace::app.vendor.team.remove-btn')</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <section class="bh-card bh-card--pad bh-field" style="gap: 14px">
        <h2 class="bh-h2">@lang('marketplace::app.vendor.team.add-btn')</h2>

        <form method="POST" action="{{ route('marketplace.vendor.team.store', $vendor->slug) }}" class="bh-row" style="align-items: flex-end">
            @csrf

            <div class="bh-field" style="flex: 2 1 260px">
                <label for="member-email" class="bh-label">@lang('marketplace::app.vendor.team.customer-email')</label>
                <input id="member-email" type="email" name="email" class="bh-input" dir="ltr" required>
            </div>

            <div class="bh-field" style="flex: 1 1 160px">
                <label for="member-role" class="bh-label">@lang('marketplace::app.vendor.fields.role')</label>
                <select id="member-role" name="role" class="bh-select">
                    <option value="admin">@lang('marketplace::app.vendor-role.admin')</option>
                    <option value="manager">@lang('marketplace::app.vendor-role.manager')</option>
                    <option value="staff" selected>@lang('marketplace::app.vendor-role.staff')</option>
                </select>
            </div>

            <button type="submit" class="bh-btn bh-btn--primary">@lang('marketplace::app.vendor.team.add-btn')</button>
        </form>
    </section>
</x-marketplace::vendor.layout>
