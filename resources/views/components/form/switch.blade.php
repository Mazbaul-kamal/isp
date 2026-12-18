@props(['name', 'label', 'checked' => false, 'help' => null, 'value' => '1'])
{{-- Pass checked with old() already applied, e.g. :checked="old('x', $model->x)". --}}
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']'], ['-', ''], $name).'-'.$value);
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'form-check form-switch mb-3']) }}>
    <input class="form-check-input" type="checkbox" role="switch" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}" @checked($checked) {{ $attributes->except(['class', 'id']) }}>
    <label class="form-check-label" for="{{ $id }}">{{ $label }}</label>
    @if ($help)
        <div class="form-text mt-0">{{ $help }}</div>
    @endif
</div>
