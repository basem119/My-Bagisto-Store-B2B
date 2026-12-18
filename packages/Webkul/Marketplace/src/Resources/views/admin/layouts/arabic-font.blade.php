{{--
    Arabic font for the admin. Bagisto's admin loads Poppins, which has no
    Arabic glyphs, so right-to-left locales fell back to the system font.
    Only text elements get the Arabic font; icon fonts keep their own family.
--}}
@if (core()->getCurrentLocale()?->direction === 'rtl')
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">

    <style data-baghub-admin-arabic>
        html[dir="rtl"] body,
        html[dir="rtl"] input,
        html[dir="rtl"] textarea,
        html[dir="rtl"] select,
        html[dir="rtl"] button,
        html[dir="rtl"] .font-poppins {
            font-family: 'IBM Plex Sans Arabic', 'Poppins', system-ui, sans-serif;
        }
    </style>
@endif
