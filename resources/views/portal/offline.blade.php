<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B7A5A">
    <title>{{ __('No internet') }}</title>
    @vite(['resources/scss/app.scss'])
</head>
<body class="collector-app portal-guest">
    <main class="collector-content d-flex flex-column align-items-center justify-content-center text-center min-vh-100">
        <i class="bi bi-wifi-off display-4 text-body-secondary mb-3"></i>
        <h1 class="fs-4">{{ __('No internet') }}</h1>
        <p class="text-body-secondary">{{ __('Your account opens when you are online. If your connection is down, call us or check again in a while.') }}</p>
        @if (setting('general.phone'))
            <a href="tel:{{ setting('general.phone') }}" class="btn btn-white mb-2"><i class="bi bi-telephone"></i> {{ \App\Support\Format::digits((string) setting('general.phone')) }}</a>
        @endif
        <a href="{{ route('portal.home') }}" class="btn btn-primary"><i class="bi bi-arrow-clockwise"></i> {{ __('Try again') }}</a>
    </main>
</body>
</html>
