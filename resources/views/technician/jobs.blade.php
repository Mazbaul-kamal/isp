@extends('layouts.field', ['fieldApp' => 'technician'])
@php use App\Support\Format; use App\Modules\Subscribers\Models\ConnectionRequest; @endphp
@section('title', __('Installations'))

@section('content')
    <h2 class="fs-6 fw-semibold mb-2">{{ __('To install') }}</h2>
    @if ($pending->isEmpty())
        <x-empty-state icon="tools" :title="__('No installations assigned')" :text="__('New connections the office gives you show here.')" />
    @else
        <div class="list-group collector-list mb-4">
            @foreach ($pending as $job)
                <a href="{{ route('technician.job', $job) }}" class="list-group-item list-group-item-action d-flex align-items-start gap-3">
                    <span class="collector-list-icon"><i class="bi bi-plug"></i></span>
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-medium text-truncate">{{ $job->name }}</span>
                        <span class="d-block small text-body-secondary text-truncate">{{ $job->number }} · {{ $job->package?->localName() }}</span>
                        <span class="d-block small text-body-secondary text-truncate"><i class="bi bi-geo-alt me-1"></i>{{ $job->address }}</span>
                    </span>
                    <span @class(['small text-nowrap', 'text-danger fw-medium' => $job->scheduled_at?->isPast()])>{{ $job->scheduled_at ? Format::dateTime($job->scheduled_at) : '—' }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($done->isNotEmpty())
        <h2 class="fs-6 fw-semibold mb-2 mt-3">{{ __('Recently installed') }}</h2>
        <div class="list-group collector-list">
            @foreach ($done as $job)
                <div class="list-group-item d-flex justify-content-between gap-2">
                    <span class="min-w-0"><span class="d-block fw-medium text-truncate">{{ $job->name }}</span><span class="small text-body-secondary">{{ $job->number }}</span></span>
                    <span class="small text-body-secondary text-nowrap">{{ __(ConnectionRequest::STAGES[$job->stage] ?? $job->stage) }}</span>
                </div>
            @endforeach
        </div>
    @endif
@endsection
