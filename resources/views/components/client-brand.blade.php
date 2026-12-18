{{-- The client's own logo (Settings → General); falls back to the company name with the Mkodex mark. --}}
@php
    $light = setting('general.logo_light');
    $dark = setting('general.logo_dark') ?: $light;
    $name = app()->getLocale() === 'bn' && setting('general.company_name_bn') ? setting('general.company_name_bn') : setting('general.company_name');
@endphp
<span {{ $attributes->merge(['class' => 'd-inline-flex align-items-center gap-2 text-reset min-w-0']) }}>
    @if ($light)
        <img src="{{ Storage::disk('public')->url($light) }}" alt="{{ $name }}" class="client-logo client-logo-light" height="32">
        <img src="{{ Storage::disk('public')->url($dark) }}" alt="{{ $name }}" class="client-logo client-logo-dark" height="32">
    @else
        <x-logo size="md" class="flex-shrink-0" :wordmark="false" />
        <span class="client-name text-truncate">{{ $name }}</span>
    @endif
</span>
