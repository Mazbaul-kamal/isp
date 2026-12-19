@extends('layouts.portal')
@php use App\Modules\Support\Models\Ticket; use App\Support\Format; use App\Support\Html; @endphp
@section('title', __('Support'))

@section('content')
    <a href="{{ route('portal.tickets.create') }}" class="btn btn-primary btn-lg w-100 mb-3"><i class="bi bi-plus-lg"></i> {{ __('Report a problem') }}</a>
    @if ($tickets->isEmpty())
        <x-empty-state icon="headset" :title="__('No complaints')" :text="__('If your internet is slow or down, tell us here and track the fix.')" />
    @else
        <div class="list-group collector-list">
            @foreach ($tickets as $ticket)
                <a href="{{ route('portal.tickets.show', $ticket) }}" class="list-group-item list-group-item-action">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="fw-medium text-truncate">{{ $ticket->subject }}</span>
                        {!! Html::badge($ticket->status, __(Ticket::STATUSES[$ticket->status] ?? $ticket->status)) !!}
                    </div>
                    <div class="small text-body-secondary">{{ $ticket->number }} · {{ $ticket->category?->localName() }} · {{ Format::date($ticket->created_at) }}</div>
                </a>
            @endforeach
        </div>
        <div class="mt-3">{{ $tickets->links() }}</div>
    @endif
@endsection
