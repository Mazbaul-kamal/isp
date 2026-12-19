@extends('layouts.field', ['fieldApp' => 'technician'])
@section('title', __('My tickets'))

@section('content')
    <div class="btn-group w-100 mb-3" role="group" aria-label="{{ __('Filter') }}">
        <a href="{{ route('technician.tickets') }}" @class(['btn', 'btn-primary' => ! $done, 'btn-white' => $done])>{{ __('To do') }}</a>
        <a href="{{ route('technician.tickets', ['show' => 'done']) }}" @class(['btn', 'btn-primary' => $done, 'btn-white' => ! $done])>{{ __('Done') }}</a>
    </div>

    @if ($tickets->isEmpty())
        <x-empty-state icon="headset" :title="$done ? __('Nothing finished yet') : __('No open tickets')" />
    @else
        <div class="list-group collector-list">
            @foreach ($tickets as $ticket)
                @include('technician.partials.ticket-item')
            @endforeach
        </div>
    @endif

    @can('tickets.create')
        <a href="{{ route('technician.tickets.create') }}" class="btn btn-white w-100 mt-3"><i class="bi bi-plus-lg"></i> {{ __('Open a ticket from the field') }}</a>
    @endcan
@endsection
