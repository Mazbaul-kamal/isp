<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title'))])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="text-center page-fade-in">
        <x-logo size="md" class="mb-4" />
        <div class="display-4 fw-bold text-primary">@yield('code')</div>
        <h1 class="h4 mt-2">@yield('title')</h1>
        <p class="text-body-secondary mx-auto">@yield('message')</p>
        <a href="{{ url('/') }}" class="btn btn-primary mt-2"><i class="bi bi-house"></i> {{ __('Go to dashboard') }}</a>
        <div class="small text-body-tertiary mt-5">{{ config('app.product_name') }} · {{ __('Designed & Developed by') }} Mkodex</div>
    </div>
</body>
</html>
