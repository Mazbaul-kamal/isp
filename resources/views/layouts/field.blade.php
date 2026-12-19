{{-- Mobile-first shell for the field PWAs (collector, technician): compact top bar, content, bottom tab bar.
     Views extend it with ['fieldApp' => 'collector'|'technician']. --}}
@php
    $user = auth()->user();
    $theme = $user?->theme ?? 'light';
    $fieldApp = $fieldApp ?? 'collector';
    $apps = [
        'collector' => [
            'label' => __('Collector'),
            'nav' => __('Collector app'),
            'tabs' => [
                ['collector.home', 'house', __('Home'), []],
                ['collector.dues', 'list-check', __('Dues'), ['collector.subscriber', 'collector.payment']],
                ['collector.collections', 'wallet2', __('My cash'), []],
            ],
        ],
        'technician' => [
            'label' => __('Technician'),
            'nav' => __('Technician app'),
            'tabs' => [
                ['technician.home', 'house', __('Home'), []],
                ['technician.tickets', 'headset', __('Tickets'), ['technician.ticket', 'technician.tickets.create']],
                ['technician.jobs', 'tools', __('Installations'), ['technician.job']],
                ['technician.outages', 'cone-striped', __('Outages'), []],
            ],
        ],
    ];
    if ($fieldApp === 'technician' && $user?->can('inventory.use') && app(\App\Modules\Core\Services\ModuleRegistry::class)->isEnabled('inventory')) {
        array_splice($apps['technician']['tabs'], 3, 0, [['technician.stock', 'box-seam', __('My stock'), ['technician.stock.use']]]);
    }
    $app = $apps[$fieldApp];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme-preference="{{ $theme }}" data-bs-theme="{{ $theme === 'dark' ? 'dark' : 'light' }}">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title'))])
    <link rel="manifest" href="{{ route($fieldApp.'.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $app['label'] }}">
</head>
<body class="collector-app" data-theme-url="{{ route('theme.update') }}" data-bangla-numerals="{{ \App\Support\Format::useBanglaDigits() ? '1' : '0' }}" data-sw="{{ route($fieldApp.'.sw') }}" data-sw-scope="/{{ $fieldApp }}/">
    <header class="collector-topbar">
        @hasSection('back')
            <a href="@yield('back')" class="btn btn-icon btn-ghost" aria-label="{{ __('Back') }}"><i class="bi bi-arrow-left"></i></a>
        @else
            <x-logo size="sm" :wordmark="false" />
        @endif
        <div class="collector-title text-truncate">@yield('title')</div>
        <div class="dropdown ms-auto">
            <button class="btn btn-icon btn-ghost" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Menu') }}">
                <span class="avatar avatar-sm avatar-initials">{{ $user?->initials() }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><h6 class="dropdown-header">{{ $user?->name }}</h6></li>
                @can('dashboard.view')
                    <li><a class="dropdown-item" href="{{ route('dashboard') }}"><i class="bi bi-grid me-2"></i>{{ __('Office panel') }}</a></li>
                @endcan
                <li>
                    <form method="POST" action="{{ route('locale.update', app()->getLocale() === 'bn' ? 'en' : 'bn') }}">@csrf
                        <button type="submit" class="dropdown-item"><i class="bi bi-translate me-2"></i>{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</button>
                    </form>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Sign out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <main id="main" class="collector-content page-fade-in" tabindex="-1">
        @yield('content')
        <div class="collector-credit">{{ __('Designed & Developed by') }} Mkodex</div>
    </main>

    <nav class="collector-tabs" aria-label="{{ $app['nav'] }}">
        @foreach ($app['tabs'] as [$route, $icon, $label, $also])
            <a href="{{ route($route) }}" @class(['collector-tab', 'active' => request()->routeIs($route, ...$also)]) @if (request()->routeIs($route)) aria-current="page" @endif>
                <i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    @include('partials.js-data')
</body>
</html>
