{{--
    Admin language switch (see SetAdminLocale). Bagisto's admin header has no
    extension hook, so this is a small fixed control at the bottom corner.
    Plain CSS: the admin's compiled Tailwind only has the classes it uses.
--}}
@php
    $adminLocales = core()->getAllLocales();
    $currentAdminLocale = app()->getLocale();
@endphp

@if ($adminLocales->count() > 1)
    <style>
        .bh-admin-lang { position: fixed; bottom: 12px; inset-inline-start: 12px; z-index: 10003; display: flex; gap: 4px; padding: 4px; border-radius: 9999px; background: #fff; border: 1px solid #e5e7eb; box-shadow: 0 1px 4px rgba(0, 0, 0, .12); font-size: 12px; }
        .bh-admin-lang a { padding: 4px 12px; border-radius: 9999px; color: #4b5563; text-decoration: none; }
        .bh-admin-lang a:hover { background: #f3f4f6; }
        .bh-admin-lang a[aria-current="true"] { background: #2563eb; color: #fff; }
        .dark .bh-admin-lang { background: #111827; border-color: #1f2937; }
        .dark .bh-admin-lang a { color: #d1d5db; }
    </style>

    <nav class="bh-admin-lang" aria-label="@lang('marketplace::app.localization.admin-language')" data-baghub-admin-language>
        @foreach ($adminLocales as $adminLocale)
            <a
                href="{{ request()->fullUrlWithQuery(['admin_locale' => $adminLocale->code]) }}"
                lang="{{ $adminLocale->code }}"
                hreflang="{{ $adminLocale->code }}"
                @if ($adminLocale->code === $currentAdminLocale) aria-current="true" @endif
            >
                {{ $adminLocale->name }}
            </a>
        @endforeach
    </nav>
@endif
