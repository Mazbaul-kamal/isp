@if ($filter->type === 'date_range')
    <input type="text" class="form-control" data-datepicker="range" data-dt-filter="{{ $filter->key }}" placeholder="{{ $filter->label }}" aria-label="{{ $filter->label }}">
@else
    <select class="form-select" data-dt-filter="{{ $filter->key }}" aria-label="{{ $filter->label }}">
        <option value="">{{ $filter->label }}: {{ __('All') }}</option>
        @foreach ($filter->options as $value => $label)
            <option value="{{ $value }}" @selected((string) request()->input('filters.'.$filter->key) === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
@endif
