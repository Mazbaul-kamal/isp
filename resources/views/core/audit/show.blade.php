@php
    $changes = $activity->attribute_changes ?? collect();
    $new = collect($changes->get('attributes', []));
    $old = collect($changes->get('old', []));
    $properties = $activity->properties ?? collect();
@endphp
<div class="modal-header">
    <h2 class="modal-title fs-5">{{ __($activity->description) }}</h2>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
</div>
<div class="modal-body">
    <dl class="row small mb-4">
        <dt class="col-sm-3 text-body-secondary">{{ __('Time') }}</dt><dd class="col-sm-9">{{ \App\Support\Format::dateTime($activity->created_at) }}</dd>
        <dt class="col-sm-3 text-body-secondary">{{ __('User') }}</dt><dd class="col-sm-9">{{ $activity->causer?->name ?? __('System') }}</dd>
        @if ($activity->subject_type)
            <dt class="col-sm-3 text-body-secondary">{{ __('Record') }}</dt><dd class="col-sm-9">{{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}</dd>
        @endif
    </dl>

    @if ($new->isNotEmpty())
        <div class="table-responsive border rounded-3">
            <table class="table table-sm">
                <thead><tr><th>{{ __('Field') }}</th><th>{{ __('Before') }}</th><th>{{ __('After') }}</th></tr></thead>
                <tbody>
                    @foreach ($new as $field => $value)
                        <tr>
                            <td class="fw-medium">{{ $field }}</td>
                            <td class="text-danger">{{ is_scalar($old->get($field)) ? $old->get($field) : json_encode($old->get($field), JSON_UNESCAPED_UNICODE) }}</td>
                            <td class="text-success">{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($properties->isNotEmpty())
        <div class="mt-3">
            <div class="small fw-semibold mb-1">{{ __('Details') }}</div>
            <pre class="bg-body-tertiary rounded-3 p-3 small mb-0">{{ json_encode($properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    @endif
</div>
