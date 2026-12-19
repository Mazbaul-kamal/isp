@extends('layouts.field', ['fieldApp' => 'technician'])
@php
    use App\Modules\Network\Models\Zone;
    use App\Support\Format;
@endphp
@section('title', __('Technician'))

@section('content')
    @foreach ($outages as $outage)
        <a href="{{ route('technician.outages') }}" class="alert alert-danger d-flex gap-2 text-decoration-none" role="alert">
            <i class="bi bi-cone-striped"></i>
            <span class="min-w-0"><span class="d-block fw-medium">{{ $outage->title }}</span><span class="small">{{ $outage->zones->map(fn (Zone $z) => $z->localName())->implode(', ') }}</span></span>
        </a>
    @endforeach

    <div class="row g-2 mb-3">
        <div class="col-6">
            <a href="{{ route('technician.tickets') }}" class="collector-stat collector-stat-link">
                <div class="collector-stat-label">{{ __('My open tickets') }}</div>
                <div class="collector-stat-value">{{ Format::number($openCount) }}</div>
                <div @class(['small', 'text-danger fw-medium' => $overdueCount > 0, 'text-body-secondary' => $overdueCount === 0])>{{ __(':count past SLA', ['count' => Format::number($overdueCount)]) }}</div>
            </a>
        </div>
        <div class="col-6">
            <a href="{{ route('technician.jobs') }}" class="collector-stat collector-stat-link">
                <div class="collector-stat-label">{{ __('Installations') }}</div>
                <div class="collector-stat-value">{{ Format::number($jobs) }}</div>
                <div class="small text-body-secondary">{{ __(':count resolved today', ['count' => Format::number($resolvedToday)]) }}</div>
            </a>
        </div>
    </div>

    <div class="d-flex align-items-center mb-2">
        <h2 class="fs-6 fw-semibold mb-0 flex-grow-1">{{ __('Next up') }}</h2>
        @can('tickets.create')
            <a href="{{ route('technician.tickets.create') }}" class="small"><i class="bi bi-plus-lg"></i> {{ __('New ticket') }}</a>
        @endcan
    </div>
    @if ($next->isEmpty())
        <x-empty-state icon="emoji-smile" :title="__('No open tickets')" :text="__('New work given to you shows here.')" />
    @else
        <div class="list-group collector-list">
            @foreach ($next as $ticket)
                @include('technician.partials.ticket-item')
            @endforeach
        </div>
    @endif
@endsection
