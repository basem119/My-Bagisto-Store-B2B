<x-shop::layouts>
    <x-slot:title>
        @lang('marketplace::app.vendor.onboarding.title')
    </x-slot>

    <div class="bh-page">
        <div class="bh-container">
            <div class="bh-auth-card bh-field" style="gap: 20px">
                <div class="bh-field" style="gap: 4px">
                    <h1 class="bh-h1">@lang('marketplace::app.vendor.onboarding.title')</h1>
                    <span class="bh-muted">@lang('marketplace::app.vendor.onboarding.subtitle')</span>
                </div>

                @include('marketplace::partials.flash')

                <form method="POST" action="{{ route('marketplace.vendor.apply.store') }}" class="bh-card bh-card--pad bh-form">
                    @csrf

                    <div class="bh-field">
                        <label for="apply-name" class="bh-label">@lang('marketplace::app.vendor.fields.business-name')</label>
                        <input id="apply-name" type="text" name="name" value="{{ old('name') }}" class="bh-input" required>
                    </div>

                    <div class="bh-field">
                        <label for="apply-email" class="bh-label">@lang('marketplace::app.vendor.fields.contact-email')</label>
                        <input id="apply-email" type="email" name="email" value="{{ old('email') }}" class="bh-input" dir="ltr" required>
                    </div>

                    <div class="bh-field">
                        <label for="apply-phone" class="bh-label">@lang('marketplace::app.vendor.fields.phone')</label>
                        <input id="apply-phone" type="tel" name="phone" value="{{ old('phone') }}" class="bh-input" dir="ltr">
                    </div>

                    <div class="bh-field">
                        <label for="apply-description" class="bh-label">@lang('marketplace::app.vendor.fields.description')</label>
                        <textarea id="apply-description" name="description" class="bh-textarea">{{ old('description') }}</textarea>
                    </div>

                    <div>
                        <button type="submit" class="bh-btn bh-btn--primary">@lang('marketplace::app.vendor.onboarding.submit-btn')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-shop::layouts>
