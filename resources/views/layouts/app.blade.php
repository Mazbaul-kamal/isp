@php
    $user = auth()->user();
    $theme = $user?->theme ?? 'light';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme-preference="{{ $theme }}" data-bs-theme="{{ $theme === 'dark' ? 'dark' : 'light' }}">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title'))])
</head>
<body data-theme-url="{{ route('theme.update') }}" data-bangla-numerals="{{ \App\Support\Format::useBanglaDigits() ? '1' : '0' }}">
    <a href="#main" class="skip-link btn btn-primary">{{ __('Skip to content') }}</a>

    <div class="app-shell">
        @include('partials.sidebar')
        <div class="sidebar-backdrop"></div>

        <div class="app-main">
            @include('partials.topbar')

            <main id="main" class="app-content page-fade-in" tabindex="-1">
                @yield('content')
            </main>

            <footer class="app-footer d-flex flex-wrap justify-content-between gap-2">
                <span>&copy; {{ \App\Support\Format::digits(now()->year) }} {{ setting('general.company_name') }}</span>
                <span>{{ config('app.product_name') }} v{{ config('app.version') }} · {{ __('Designed & Developed by') }} <a href="{{ config('app.vendor.website') }}" target="_blank" rel="noopener" class="fw-medium">Mkodex</a></span>
            </footer>
        </div>
    </div>

    @include('partials.command-palette')

    <div class="modal fade" id="remote-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content"></div>
        </div>
    </div>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="remote-offcanvas" aria-label="{{ __('Form') }}"></div>

    @include('partials.js-data')
    @stack('scripts')
</body>
</html>
