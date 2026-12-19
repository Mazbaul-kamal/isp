@php
    use App\Modules\Support\Models\Ticket;
    use App\Support\Format;
    use App\Support\Html;
@endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="small text-body-secondary">{{ __('Latest :count tickets', ['count' => Format::number(15)]) }}</span>
    @can('tickets.create')
        <a href="{{ route('tickets.create', ['subscriber' => $subscriber->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> {{ __('New ticket') }}</a>
    @endcan
</div>
@if ($tickets->isEmpty())
    <x-empty-state icon="headset" :title="__('No tickets yet')" />
@else
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">{{ __('Ticket') }}</th><th scope="col">{{ __('Subject') }}</th><th scope="col">{{ __('Assigned to') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
            <tbody>
                @foreach ($tickets as $item)
                    <tr>
                        <td class="text-nowrap"><a href="{{ route('tickets.show', $item) }}" class="fw-medium">{{ $item->number }}</a><div class="small text-body-secondary">{{ Format::date($item->created_at) }}</div></td>
                        <td>{{ $item->subject }}<div class="small text-body-secondary">{{ $item->category?->localName() }}</div></td>
                        <td class="small">{{ $item->assignee->name ?? '—' }}</td>
                        <td>{!! Html::badge($item->status, __(Ticket::STATUSES[$item->status] ?? $item->status)) !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
