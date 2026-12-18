@props(['name', 'label' => null, 'value' => null, 'required' => false, 'help' => null, 'rows' => 3, 'bag' => 'default'])
@php
    $id = $attributes->get('id', 'f-'.$name);
    $error = $errors->getBag($bag)->first($name);
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }}@if ($required)<span class="required" aria-hidden="true">*</span>@endif</label>
    @endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" @if ($required) required @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except(['class', 'id'])->merge(['class' => 'form-control'.($error ? ' is-invalid' : '')]) }}>{{ old($name, $value) }}</textarea>
    @if ($error)
        <div class="invalid-feedback" id="{{ $id }}-error">{{ $error }}</div>
    @endif
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>
