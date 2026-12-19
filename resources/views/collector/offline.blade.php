<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B7A5A">
    <title>{{ __('No internet') }}</title>
    @vite(['resources/scss/app.scss'])
</head>
<body class="collector-app">
    <main class="collector-content d-flex flex-column align-items-center justify-content-center text-center min-vh-100">
        <i class="bi bi-wifi-off display-4 text-body-secondary mb-3"></i>
        <h1 class="fs-4">{{ __('No internet') }}</h1>
        <p class="text-body-secondary">{{ __('Payments are saved only when you are online, so nothing was lost. Check your connection and try again.') }}</p>
        <a href="{{ route('collector.home') }}" class="btn btn-primary"><i class="bi bi-arrow-clockwise"></i> {{ __('Try again') }}</a>
    </main>
</body>
</html>
