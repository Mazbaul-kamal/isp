@extends('layouts.field', ['fieldApp' => 'technician'])
@php use App\Support\Format; @endphp
@section('title', $job->number)
@section('back', route('technician.jobs'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="fw-semibold fs-5">{{ $job->name }}</div>
            <div class="small text-body-secondary mb-2">{{ $job->package?->localName() ?? '—' }} · {{ $job->zone?->localName() ?? '—' }}</div>
            <div class="small mb-2"><i class="bi bi-geo-alt me-1"></i>{{ $job->address }}</div>
            @if ($job->scheduled_at)
                <div class="small mb-2"><i class="bi bi-calendar-event me-1"></i>{{ Format::dateTime($job->scheduled_at) }}</div>
            @endif
            @if ($job->survey_note)
                <div class="small text-body-secondary mb-2">{{ __('Survey') }}: {{ $job->survey_note }}</div>
            @endif
            <div class="d-flex gap-2">
                <a href="tel:{{ $job->phone }}" class="btn btn-white flex-fill"><i class="bi bi-telephone"></i> {{ Format::digits($job->phone) }}</a>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($job->address) }}" target="_blank" rel="noopener" class="btn btn-white flex-fill"><i class="bi bi-map"></i> {{ __('Map') }}</a>
            </div>
        </div>
    </div>

    @if ($job->stage === 'survey')
        <form method="POST" action="{{ route('technician.install', $job) }}" class="card" novalidate>
            @csrf
            <div class="card-body">
                <h2 class="fs-6 fw-semibold mb-3">{{ __('Installation done') }}</h2>
                <x-form.textarea name="installation_note" :label="__('Note')" rows="3" :placeholder="__('Cable length, ONU serial, box and port…')" />
                <button type="submit" class="btn btn-success btn-lg w-100"><i class="bi bi-check2-circle"></i> {{ __('Mark installed') }}</button>
            </div>
        </form>
    @else
        <div class="alert alert-success mb-0">{{ __('Installed. The office will finish the connection.') }}</div>
    @endif
@endsection
