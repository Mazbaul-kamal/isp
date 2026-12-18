@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <div class="empty-state-icon"><i class="bi bi-{{ $icon }}"></i></div>
    <div class="empty-state-title">{{ $title }}</div>
    @if ($text)
        <p class="empty-state-text">{{ $text }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
