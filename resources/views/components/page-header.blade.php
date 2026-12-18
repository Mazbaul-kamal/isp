@props(['title', 'description' => null, 'breadcrumbs' => []])
<div class="page-header">
    <div class="min-w-0">
        @if ($breadcrumbs)
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="bi bi-house"></i><span class="visually-hidden">{{ __('Dashboard') }}</span></a></li>
                    @foreach ($breadcrumbs as $label => $url)
                        @if ($loop->last || ! $url)
                            <li class="breadcrumb-item active" aria-current="page">{{ is_int($label) ? $url : $label }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($description)
            <p class="page-description">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
