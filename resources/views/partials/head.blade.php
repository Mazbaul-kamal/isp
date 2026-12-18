<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#0B7A5A">
<meta name="robots" content="noindex, nofollow">
<title>{{ trim(($title ?? '') . ' · ' . setting('general.company_name'), ' ·') }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
{{-- Apply the saved theme before paint to avoid a flash. --}}
<script>
    (function () {
        var d = document.documentElement, p = d.dataset.themePreference || localStorage.getItem('mk-theme') || 'light';
        d.dataset.themePreference = p;
        d.setAttribute('data-bs-theme', p === 'auto' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : p);
    })();
</script>
@vite(['resources/scss/app.scss', 'resources/js/app.js'])
