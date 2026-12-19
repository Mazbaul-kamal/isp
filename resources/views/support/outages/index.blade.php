@extends('layouts.app')
@php
    use App\Modules\Network\Models\Zone;
    use App\Support\Format;
@endphp
@section('title', __('Outages'))

@section('content')
    <x-page-header :title="bi('Outages')" :description="__('Announce a fiber cut or power problem to every subscriber in the affected zones, then tell them when service is back.')"
        :breadcrumbs="[__('Support') => route('tickets.index'), __('Outages') => null]">
        <x-slot:actions>
            @can('outages.manage')
                <a href="{{ route('outages.create') }}" class="btn btn-primary"><i class="bi bi-megaphone"></i> {{ __('Announce outage') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @foreach ($ongoing as $outage)
        <div class="alert alert-danger d-flex flex-wrap gap-2 align-items-center" role="alert">
            <i class="bi bi-cone-striped"></i>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-medium">{{ $outage->title }} · {{ $outage->zones->map(fn (Zone $z) => $z->localName())->implode(', ') }}</div>
                <div class="small">{{ __('Since :time', ['time' => Format::dateTime($outage->starts_at)]) }}@if ($outage->expected_end_at) · {{ __('Expected fix :time', ['time' => Format::dateTime($outage->expected_end_at)]) }}@endif</div>
            </div>
            @can('outages.manage')
                <button type="button" class="btn btn-sm btn-success" data-remote-offcanvas="{{ route('outages.resolve.form', $outage) }}"><i class="bi bi-check2-circle"></i> {{ __('Service restored') }}</button>
            @endcan
        </div>
    @endforeach

    <x-data-table :table="$table" :url="route('outages.index')" />
@endsection
