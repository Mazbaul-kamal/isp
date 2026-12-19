@extends('layouts.field', ['fieldApp' => 'technician'])
@php use App\Support\Format; use App\Modules\Network\Models\Zone; @endphp
@section('title', __('Outages'))

@section('content')
    <h2 class="fs-6 fw-semibold mb-2">{{ __('Ongoing') }}</h2>
    @forelse ($active as $outage)
        <div class="card mb-2 border-danger">
            <div class="card-body">
                <div class="fw-medium">{{ $outage->title }}</div>
                <div class="small text-body-secondary mb-1">{{ $outage->zones->map(fn (Zone $z) => $z->localName())->implode(', ') }}</div>
                <div class="small">{{ $outage->message }}</div>
                <div class="small text-body-secondary mt-1">{{ __('Since :time', ['time' => Format::dateTime($outage->starts_at)]) }}@if ($outage->expected_end_at) · {{ __('Expected fix :time', ['time' => Format::dateTime($outage->expected_end_at)]) }}@endif</div>
            </div>
        </div>
    @empty
        <x-empty-state icon="check2-circle" :title="__('No outages in your areas')" />
    @endforelse

    @if ($recent->isNotEmpty())
        <h2 class="fs-6 fw-semibold mb-2 mt-4">{{ __('Recently restored') }}</h2>
        <div class="list-group collector-list">
            @foreach ($recent as $outage)
                <div class="list-group-item">
                    <div class="fw-medium">{{ $outage->title }}</div>
                    <div class="small text-body-secondary">{{ $outage->zones->map(fn (Zone $z) => $z->localName())->implode(', ') }} · {{ Format::dateTime($outage->resolved_at) }}</div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
