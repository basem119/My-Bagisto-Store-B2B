<x-marketplace::vendor.layout :vendor="$vendor" active="profile" :title="trans('marketplace::app.vendor.profile.title')">
    <h1 class="bh-h1">@lang('marketplace::app.vendor.profile.title')</h1>

    <form method="POST" action="{{ route('marketplace.vendor.profile.update', $vendor->slug) }}" class="bh-card bh-card--pad bh-form" style="max-width: 720px">
        @csrf
        @method('PUT')

        <div class="bh-field">
            <label for="vendor-name" class="bh-label">@lang('marketplace::app.vendor.fields.name')</label>
            <input id="vendor-name" type="text" name="name" value="{{ old('name', $vendor->name) }}" class="bh-input" required>
        </div>

        <div class="bh-field">
            <label for="vendor-email" class="bh-label">@lang('marketplace::app.vendor.fields.email')</label>
            <input id="vendor-email" type="email" name="email" value="{{ old('email', $vendor->email) }}" class="bh-input" dir="ltr" required>
        </div>

        <div class="bh-field">
            <label for="vendor-phone" class="bh-label">@lang('marketplace::app.vendor.fields.phone')</label>
            <input id="vendor-phone" type="tel" name="phone" value="{{ old('phone', $vendor->phone) }}" class="bh-input" dir="ltr">
        </div>

        <div class="bh-field">
            <label for="vendor-description" class="bh-label">@lang('marketplace::app.vendor.fields.description')</label>
            <textarea id="vendor-description" name="description" class="bh-textarea">{{ old('description', $vendor->description) }}</textarea>
        </div>

        <div>
            <button type="submit" class="bh-btn bh-btn--primary">@lang('marketplace::app.vendor.profile.save-btn')</button>
        </div>
    </form>
</x-marketplace::vendor.layout>
