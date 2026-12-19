@extends('layouts.portal')
@php use App\Modules\Billing\Models\Payment; use App\Support\Format; use App\Support\Html; @endphp
@section('title', __('Payments'))

@section('content')
    <ul class="nav nav-pills nav-fill mb-3">
        <li class="nav-item"><a class="nav-link" href="{{ route('portal.invoices') }}">{{ __('Bills') }}</a></li>
        <li class="nav-item"><a class="nav-link active" aria-current="page" href="{{ route('portal.payments') }}">{{ __('Payments') }}</a></li>
    </ul>
    @if ($payments->isEmpty())
        <x-empty-state icon="wallet2" :title="__('No payments yet')" />
    @else
        <div class="list-group collector-list">
            @foreach ($payments as $payment)
                <div class="list-group-item">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="fw-medium">{{ Payment::METHODS[$payment->method] ?? $payment->method }}@if ($payment->trx_id) · <span class="font-monospace small">{{ $payment->trx_id }}</span>@endif</span>
                        <span class="fw-semibold text-nowrap">{{ Format::money($payment->amount) }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 small text-body-secondary">
                        <span>{{ Format::dateTime($payment->collected_at) }}@if ($payment->receipt_no && $payment->isVerified()) · {{ $payment->receipt_no }}@endif</span>
                        {!! Html::badge($payment->status, $payment->isPending() ? __('Being checked') : __(Payment::STATUSES[$payment->status] ?? $payment->status)) !!}
                    </div>
                    @if ($payment->status === Payment::STATUS_REJECTED && $payment->reject_reason)
                        <div class="small text-danger mt-1">{{ $payment->reject_reason }}</div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-3">{{ $payments->links() }}</div>
    @endif
@endsection
