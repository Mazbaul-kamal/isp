@props(['product' => 'ISP', 'size' => 'md', 'mono' => false, 'wordmark' => true])
{{-- Mkodex wordmark: mark + "mkodex" + product word. Sizes: sm | md | lg. --}}
<span {{ $attributes->merge(['class' => "mk-logo mk-logo-{$size}"]) }} aria-label="Mkodex {{ $product }}">
    <svg class="mk-logo-mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
        <rect width="32" height="32" rx="8" class="{{ $mono ? 'mk-logo-bg-mono' : 'mk-logo-bg' }}"/>
        <path d="M8 22V10.5l5.2 6.6 2.8-3.6 2.8 3.6L24 10.5V22" class="mk-logo-stroke" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="24" cy="22" r="2.2" class="mk-logo-dot"/>
    </svg>
    @if ($wordmark)
        <span class="logo-word">{{ 'mkodex' }}@if ($product)<span class="mk-logo-product">{{ $product }}</span>@endif</span>
    @endif
</span>
