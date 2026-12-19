{{-- Self-care portal shell (installable PWA at /portal). Phone-first, same look as the field apps.
     Guest pages (sign-in) pass ['guest' => true] and get no tab bar. --}}
@php
    $guest = $guest ?? false;
    $customer = \Illuminate\Support\Facades\Auth::guard('subscriber')->user();
    $supportOn = app(\App\Modules\Core\Services\ModuleRegistry::class)->isEnabled('support');
    $tabs = array_values(array_filter([
        ['portal.home', 'house', __('Home'), []],
        ['portal.invoices', 'receipt', __('Bills'), ['portal.invoices.*', 'portal.payments']],
        ['portal.pay', 'wallet2', __('Pay'), []],
        $supportOn ? ['portal.tickets.index', 'headset', __('Support'), ['portal.tickets.*']] : null,
        ['portal.account', 'person-circle', __('Account'), ['portal.packages']],
    ]));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title'))])
    <link rel="manifest" href="{{ route('portal.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ __('My internet') }}">
</head>
<body @class(['collector-app', 'portal-guest' => $guest]) data-bangla-numerals="{{ \App\Support\Format::useBanglaDigits() ? '1' : '0' }}" data-sw="{{ route('portal.sw') }}" data-sw-scope="/portal/">
    <header class="collector-topbar">
        @hasSection('back')
            <a href="@yield('back')" class="btn btn-icon btn-ghost" aria-label="{{ __('Back') }}"><i class="bi bi-arrow-left"></i></a>
        @else
            <x-client-brand />
        @endif
        <div class="collector-title text-truncate">@hasSection('back') @yield('title') @endif</div>
        <div class="ms-auto d-flex align-items-center gap-1">
            <form method="POST" action="{{ route('locale.update', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" data-no-loading>@csrf
                <button type="submit" class="btn btn-sm btn-ghost" aria-label="{{ __('Change language') }}"><i class="bi bi-translate"></i> {{ app()->getLocale() === 'bn' ? 'EN' : 'বাং' }}</button>
            </form>
            @if ($customer && ! $guest)
                <a href="{{ route('portal.account') }}" class="btn btn-icon btn-ghost" aria-label="{{ __('Account') }}">
                    <span class="avatar avatar-sm avatar-initials">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                </a>
            @endif
        </div>
    </header>

    <main id="main" class="collector-content page-fade-in" tabindex="-1">
        @yield('content')
        <div class="collector-credit">{{ setting('general.company_name') }}@if (setting('general.phone')) · <a href="tel:{{ setting('general.phone') }}" class="link-secondary">{{ \App\Support\Format::digits((string) setting('general.phone')) }}</a>@endif<br>{{ __('Designed & Developed by') }} Mkodex</div>
    </main>

    @unless ($guest)
        <nav class="collector-tabs" aria-label="{{ __('Self-care portal') }}">
            @foreach ($tabs as [$route, $icon, $label, $also])
                <a href="{{ route($route) }}" @class(['collector-tab', 'active' => request()->routeIs($route, ...$also)]) @if (request()->routeIs($route)) aria-current="page" @endif>
                    <i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
    @endunless

    @include('partials.js-data')
</body>
</html>
