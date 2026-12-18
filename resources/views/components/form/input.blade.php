@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'help' => null,
    'icon' => null,
    'bag' => 'default',
])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', 'f-'.str_replace('.', '-', $key));
    $error = $errors->getBag($bag)->first($key);
    $current = $type === 'password' ? null : old($key, $value);
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }}@if ($required)<span class="required" aria-hidden="true">*</span>@endif</label>
    @endif
    <div class="{{ $icon || $type === 'password' ? 'input-group' : '' }} {{ $error ? 'has-validation' : '' }}">
        @if ($icon)
            <span class="input-group-text"><i class="bi bi-{{ $icon }}"></i></span>
        @endif
        <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}"
            @if ($current !== null) value="{{ $current }}" @endif
            @if ($required) required @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($help) aria-describedby="{{ $id }}-help" @endif
            {{ $attributes->except(['class', 'id'])->merge(['class' => 'form-control'.($error ? ' is-invalid' : '')]) }}>
        @if ($type === 'password')
            <button type="button" class="btn btn-white" data-password-toggle="#{{ $id }}" aria-label="{{ __('Show password') }}"><i class="bi bi-eye"></i></button>
        @endif
        @if ($error)
            <div class="invalid-feedback" id="{{ $id }}-error">{{ $error }}</div>
        @endif
    </div>
    @if ($help)
        <div class="form-text" id="{{ $id }}-help">{{ $help }}</div>
    @endif
</div>
