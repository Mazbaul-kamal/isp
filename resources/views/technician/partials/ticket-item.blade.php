{{-- One ticket row in the technician lists. --}}
@php
    use App\Modules\Support\Models\Ticket;
    use App\Support\Format;
    use App\Support\Html;
@endphp
<a href="{{ route('technician.ticket', $ticket) }}" class="list-group-item list-group-item-action d-flex align-items-start gap-3">
    <span class="collector-list-icon"><i class="bi bi-{{ $ticket->isOverdue() ? 'alarm' : 'headset' }}"></i></span>
    <span class="flex-grow-1 min-w-0">
        <span class="d-block fw-medium text-truncate">{{ $ticket->subject }}</span>
        <span class="d-block small text-body-secondary text-truncate">{{ $ticket->number }} · {{ $ticket->contactName() }}</span>
        @if ($ticket->subscriber?->address)
            <span class="d-block small text-body-secondary text-truncate"><i class="bi bi-geo-alt me-1"></i>{{ $ticket->subscriber->address }}</span>
        @endif
    </span>
    <span class="text-end text-nowrap">
        {!! Html::badge($ticket->status, __(Ticket::STATUSES[$ticket->status] ?? $ticket->status)) !!}
        @if ($ticket->isActive() && $ticket->sla_due_at)
            <span @class(['d-block small mt-1', 'text-danger fw-medium' => $ticket->isOverdue(), 'text-body-secondary' => ! $ticket->isOverdue()])>
                {{ $ticket->isOverdue() ? __(':time late', ['time' => Format::span($ticket->sla_due_at)]) : __('in :time', ['time' => Format::span($ticket->sla_due_at)]) }}
            </span>
        @endif
    </span>
</a>
