@extends('layouts.portal')
@php use App\Modules\Support\Models\Ticket; use App\Support\Format; use App\Support\Html; @endphp
@section('title', $ticket->number)
@section('back', route('portal.tickets.index'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <div class="fw-semibold fs-5">{{ $ticket->subject }}</div>
                    <div class="small text-body-secondary">{{ $ticket->category?->localName() }} · {{ Format::dateTime($ticket->created_at) }}</div>
                </div>
                {!! Html::badge($ticket->status, __(Ticket::STATUSES[$ticket->status] ?? $ticket->status)) !!}
            </div>
            @if ($ticket->assignee && $ticket->isActive())
                <div class="small mt-2"><i class="bi bi-person-badge me-1"></i>{{ __('Technician: :name', ['name' => $ticket->assignee->name]) }}
                    @if ($ticket->assignee->phone) · <a href="tel:{{ $ticket->assignee->phone }}">{{ Format::digits($ticket->assignee->phone) }}</a>@endif
                </div>
            @endif
        </div>
    </div>

    <ul class="timeline mb-3">
        @foreach ($ticket->updates as $update)
            @php
                $title = match ($update->type) {
                    'created' => __('Complaint received'),
                    'assign' => $update->assignee ? __('Technician :name is on it', ['name' => $update->assignee->name]) : __('Waiting for a technician'),
                    'customer' => __('You wrote'),
                    default => __('Status: :status', ['status' => __(Ticket::STATUSES[$update->status_to] ?? (string) $update->status_to)]),
                };
            @endphp
            <li class="timeline-item">
                <span @class(['timeline-icon', 'timeline-icon-success' => in_array($update->status_to, [Ticket::STATUS_RESOLVED, Ticket::STATUS_CLOSED], true), 'timeline-icon-info' => $update->type === 'customer'])>
                    <i class="bi bi-{{ match ($update->type) { 'created' => 'plus-circle', 'assign' => 'person-check', 'customer' => 'person', default => 'arrow-left-right' } }}"></i>
                </span>
                <div class="min-w-0">
                    <div class="fw-medium">{{ $title }}</div>
                    @if ($update->note)<div class="small text-break text-prewrap">{{ $update->note }}</div>@endif
                    <div class="small text-body-secondary">{{ Format::dateTime($update->created_at) }}</div>
                </div>
            </li>
        @endforeach
    </ul>

    @if ($ticket->isActive())
        <form method="POST" action="{{ route('portal.tickets.reply', $ticket) }}" class="card" novalidate>
            @csrf
            <div class="card-body">
                <x-form.textarea name="note" :label="__('Add a message')" rows="2" required />
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send"></i> {{ __('Send') }}</button>
            </div>
        </form>
    @else
        <a href="{{ route('portal.tickets.create') }}" class="btn btn-white w-100">{{ __('Still a problem? Open a new complaint') }}</a>
    @endif
@endsection
