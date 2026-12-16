{{-- BagHub brand layer: font + tokens, on Bagisto's head.after hook (after the shop CSS). --}}
<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
<style data-baghub-brand>
{!! \Webkul\Marketplace\Support\Brand::stylesheet() !!}
</style>
