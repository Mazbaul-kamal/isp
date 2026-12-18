@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'multiple' => false,
    'help' => null,
    'tom' => true,
    'bag' => 'default',
])
@php
    $key = str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'));
    $id = $attributes->get('id', 'f-'.str_replace('.', '-', $key));
    $error = $errors->getBag($bag)->first($key) ?: $errors->getBag($bag)->first($key.'.*');
    $selected = collect(old($key, $value))->map(fn ($v) => (string) $v)->all();
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }}@if ($required)<span class="required" aria-hidden="true">*</span>@endif</label>
    @endif
    <select name="{{ $name }}" id="{{ $id }}" @if ($multiple) multiple @endif @if ($required) required @endif @if ($tom) data-tom-select @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except(['class', 'id'])->merge(['class' => 'form-select'.($error ? ' is-invalid' : '')]) }}>
        @if ($placeholder !== null && ! $multiple)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected(in_array((string) $optionValue, $selected, true))>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($error)
        <div class="invalid-feedback d-block" id="{{ $id }}-error">{{ $error }}</div>
    @endif
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>
