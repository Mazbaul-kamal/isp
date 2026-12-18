<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title'))])
</head>
<body>
    <div class="auth-page">
        <aside class="auth-aside">
            <div class="text-white"><x-logo size="lg" class="text-white" /></div>
            <div class="my-auto py-5">
                <p class="auth-tagline mb-4">{{ setting('general.tagline') }}</p>
                <div class="auth-feature"><i class="bi bi-people"></i><div>{{ __('Subscribers, packages and zones in one place') }}</div></div>
                <div class="auth-feature"><i class="bi bi-receipt"></i><div>{{ __('Monthly billing with automatic disconnect and reconnect') }}</div></div>
                <div class="auth-feature"><i class="bi bi-phone"></i><div>{{ __('bKash, Nagad and field collection') }}</div></div>
                <div class="auth-feature"><i class="bi bi-headset"></i><div>{{ __('Support tickets and field service') }}</div></div>
            </div>
            <div class="small opacity-75">{{ config('app.product_name') }} · {{ config('app.product_name_bn') }}</div>
        </aside>

        <main class="auth-main">
            <div class="auth-card page-fade-in">
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <x-client-brand />
                    <form method="POST" action="{{ route('locale.update', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" data-no-loading>
                        @csrf
                        <button type="submit" class="btn btn-sm btn-white"><i class="bi bi-translate"></i> {{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</button>
                    </form>
                </div>

                @yield('content')

                <div class="auth-credit">
                    <div><x-logo size="sm" /></div>
                    <div class="mt-1">{{ config('app.product_name') }} {{ __('by') }} Mkodex · {{ __('Designed & Developed by') }} Mkodex</div>
                </div>
            </div>
        </main>
    </div>
    @include('partials.js-data')
</body>
</html>
