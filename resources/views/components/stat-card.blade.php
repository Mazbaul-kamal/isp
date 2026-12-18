@props(['label', 'value', 'icon' => 'graph-up', 'tone' => 'primary', 'hint' => null, 'href' => null])
<div {{ $attributes->merge(['class' => 'card stat-card h-100']) }}>
    <div class="card-body d-flex gap-3 align-items-start">
        <span class="stat-icon tone-{{ $tone }}"><i class="bi bi-{{ $icon }}"></i></span>
        <div class="min-w-0">
            <div class="stat-label">{{ $label }}</div>
            <div class="stat-value">{{ $value }}</div>
            @if ($hint)
                <div class="stat-trend text-body-secondary">{{ $hint }}</div>
            @endif
        </div>
        @if ($href)
            <a href="{{ $href }}" class="stretched-link" aria-label="{{ $label }}"></a>
        @endif
    </div>
</div>
