@extends('layouts.field', ['fieldApp' => 'collector'])
@php use App\Support\Format; use App\Support\Html; use App\Modules\Billing\Models\Payment; use App\Modules\Billing\Models\CollectorSubmission; @endphp
@section('title', __('My cash'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-body-secondary small">{{ __('Cash in hand') }}</div>
                    <div class="fs-3 fw-semibold">{{ Format::money($cash['amount']) }}</div>
                    <div class="small text-body-secondary">{{ __(':count payments', ['count' => Format::number($cash['count'])]) }}</div>
                </div>
                <i class="bi bi-wallet2 fs-1 text-warning"></i>
            </div>
            @if ($cash['count'] > 0)
                <form method="POST" action="{{ route('collector.submit') }}" class="mt-3" data-confirm="{{ __('Submit :amount to the office?', ['amount' => Format::money($cash['amount'])]) }}" data-confirm-tone="neutral">
                    @csrf
                    <x-form.input name="note" :label="__('Note')" :placeholder="__('Optional')" class="mb-2" />
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-safe"></i> {{ __('Submit cash to office') }}</button>
                </form>
            @endif
        </div>
    </div>

    <form method="GET" class="d-flex gap-2 align-items-center mb-2">
        <h2 class="fs-6 fw-semibold mb-0 flex-grow-1">{{ __('Collections') }}</h2>
        <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control form-control-sm w-auto" aria-label="{{ __('Date') }}" data-autosubmit>
    </form>
    @if ($payments->isEmpty())
        <x-empty-state icon="wallet2" :title="__('No collections on this day')" />
    @else
        <div class="list-group collector-list mb-1">
            @foreach ($payments as $payment)
                <a href="{{ route('collector.payment', $payment) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                    <span class="min-w-0">
                        <span class="d-block text-truncate">{{ $payment->subscriber->name ?? '—' }}</span>
                        <span class="small text-body-secondary">{{ Format::dateTime($payment->collected_at) }} · {{ __(Payment::METHODS[$payment->method] ?? $payment->method) }}</span>
                    </span>
                    <span class="text-end">
                        <span class="d-block fw-medium text-nowrap">{{ Format::money($payment->amount) }}</span>
                        {!! Html::badge($payment->status, __(Payment::STATUSES[$payment->status] ?? $payment->status)) !!}
                    </span>
                </a>
            @endforeach
        </div>
        <div class="small text-end text-body-secondary mb-3">{{ __('Total') }}: {{ Format::money($payments->whereIn('status', [Payment::STATUS_VERIFIED, Payment::STATUS_PENDING])->sum('amount')) }}</div>
    @endif

    @if ($submissions->isNotEmpty())
        <h2 class="fs-6 fw-semibold mb-2">{{ __('Cash submissions') }}</h2>
        <div class="list-group collector-list">
            @foreach ($submissions as $submission)
                <div class="list-group-item d-flex justify-content-between gap-2">
                    <span><span class="d-block">{{ $submission->number }}</span><span class="small text-body-secondary">{{ Format::dateTime($submission->created_at) }}</span></span>
                    <span class="text-end">
                        <span class="d-block fw-medium text-nowrap">{{ Format::money($submission->amount) }}</span>
                        {!! Html::badge($submission->isPending() ? 'pending' : 'verified', __(CollectorSubmission::STATUSES[$submission->status])) !!}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
@endsection
