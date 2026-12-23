<aside class="app-sidebar" data-bs-theme="dark" aria-label="{{ __('Main navigation') }}">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="text-decoration-none min-w-0">
            <x-client-brand />
        </a>
    </div>

    <nav class="sidebar-nav">
        @foreach ($navigation as $group)
            <div class="sidebar-group-title"><span>{{ __($group['group']) }}</span></div>
            @foreach ($group['items'] as $item)
                @php
                    $active = request()->routeIs($item['active'] ?? $item['route']);
                    $bilingual = bi($item['label']) !== __($item['label']);
                @endphp
                <a href="{{ route($item['route']) }}" class="sidebar-link {{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif title="{{ __($item['label']) }}">
                    <span class="sidebar-icon" aria-hidden="true"><i class="bi bi-{{ $item['icon'] }}"></i></span>
                    <span class="sidebar-label">
                        {{ __($item['label']) }}
                        @if ($bilingual)<small lang="en">{{ $item['label'] }}</small>@endif
                    </span>
                </a>
            @endforeach
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <x-logo size="sm" />
        <div class="mt-1">{{ __('Designed & Developed by') }} Mkodex</div>
    </div>
</aside>
