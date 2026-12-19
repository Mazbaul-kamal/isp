{{-- Ticket history: creation, assignments, status changes and notes with field photos. --}}
@php
    use App\Modules\Support\Models\Ticket;
    use App\Support\Format;
@endphp
<ul class="timeline">
    @foreach ($ticket->updates as $update)
        @php
            [$icon, $tone] = match (true) {
                $update->type === 'created' => ['plus-circle', ''],
                $update->type === 'assign' => ['person-check', ''],
                $update->type === 'customer' => ['person', 'timeline-icon-info'],
                $update->status_to === Ticket::STATUS_RESOLVED, $update->status_to === Ticket::STATUS_CLOSED => ['check2-circle', 'timeline-icon-success'],
                $update->type === 'status' => ['arrow-left-right', 'timeline-icon-warning'],
                default => ['chat-left-text', ''],
            };
            $title = match ($update->type) {
                'created' => __('Ticket opened'),
                'assign' => $update->assignee ? __('Assigned to :name', ['name' => $update->assignee->name]) : __('Moved back to the queue'),
                'status' => __('Status: :from → :to', ['from' => __(Ticket::STATUSES[$update->status_from] ?? (string) $update->status_from), 'to' => __(Ticket::STATUSES[$update->status_to] ?? (string) $update->status_to)]),
                'customer' => __('Customer wrote'),
                default => __('Note'),
            };
        @endphp
        <li class="timeline-item">
            <span class="timeline-icon {{ $tone }}"><i class="bi bi-{{ $icon }}"></i></span>
            <div class="min-w-0">
                <div class="fw-medium">{{ $title }}</div>
                @if ($update->note)<div class="small text-break text-prewrap">{{ $update->note }}</div>@endif
                @if ($update->media->isNotEmpty())
                    <div class="ticket-photos">
                        @foreach ($update->media as $photo)
                            <a href="{{ route('tickets.media', [$ticket, $photo]) }}" target="_blank" rel="noopener"><img src="{{ route('tickets.media', [$ticket, $photo]) }}" alt="{{ __('Field photo') }}" loading="lazy"></a>
                        @endforeach
                    </div>
                @endif
                <div class="small text-body-secondary">
                    {{ Format::dateTime($update->created_at) }}@if ($update->user) · {{ $update->user->name }}@endif
                    @if ($update->sms_sent) · <i class="bi bi-chat-dots"></i> {{ __('SMS sent') }}@endif
                </div>
            </div>
        </li>
    @endforeach
</ul>
