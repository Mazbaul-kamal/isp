@props(['title' => null, 'subtitle' => null, 'bodyClass' => '', 'flush' => false])
<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || isset($header) || isset($actions))
        <div class="card-header">
            @isset($header)
                {{ $header }}
            @else
                <div class="min-w-0 flex-grow-1">
                    <h2 class="card-title">{{ $title }}</h2>
                    @if ($subtitle)
                        <div class="card-subtitle">{{ $subtitle }}</div>
                    @endif
                </div>
            @endisset
            @isset($actions)
                <div class="d-flex gap-2 ms-auto">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    @if ($flush)
        {{ $slot }}
    @else
        <div class="card-body {{ $bodyClass }}">{{ $slot }}</div>
    @endif
    @isset($footer)
        <div class="card-footer">{{ $footer }}</div>
    @endisset
</div>
