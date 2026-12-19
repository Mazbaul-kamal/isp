@extends('layouts.field', ['fieldApp' => 'collector'])
@php use App\Support\Format; use App\Modules\Billing\Models\Payment; @endphp
@section('title', __('Receipt').' '.$payment->receipt_no)
@section('back', $payment->subscriber ? route('collector.subscriber', $payment->subscriber) : route('collector.home'))

@section('content')
    <div class="card mb-3 text-center">
        <div class="card-body py-4">
            @if ($payment->isVerified())
                <div class="collector-done"><i class="bi bi-check-lg"></i></div>
                <div class="text-body-secondary">{{ __('Payment received') }}</div>
            @else
                <div class="collector-done collector-done-wait"><i class="bi bi-hourglass-split"></i></div>
                <div class="text-body-secondary">{{ __('Waiting for office verification') }}</div>
            @endif
            <div class="display-6 fw-semibold my-2">{{ Format::money($payment->amount) }}</div>
            <div class="fw-medium">{{ $payment->subscriber->name ?? '' }}</div>
            <div class="small text-body-secondary">{{ $payment->subscriber->code ?? '' }} · {{ __(Payment::METHODS[$payment->method] ?? $payment->method) }}@if ($payment->trx_id) · {{ $payment->trx_id }}@endif</div>
            <div class="small text-body-secondary">{{ $payment->receipt_no }} · {{ Format::dateTime($payment->collected_at) }}</div>
            @if ($payment->isVerified())
                <div class="mt-2 small">{{ $outstanding > 0 ? __('Still due: :amount', ['amount' => Format::money($outstanding)]) : __('All bills paid.') }}</div>
            @endif
        </div>
    </div>

    <div class="d-grid gap-2">
        <a href="{{ route('payments.receipt', [$payment, 'paper' => 'thermal']) }}" target="_blank" rel="noopener" class="btn btn-primary btn-lg"><i class="bi bi-printer"></i> {{ __('Print receipt (80mm)') }}</a>
        @if ($payment->isVerified())
            <form method="POST" action="{{ route('collector.sms', $payment) }}" class="d-grid">@csrf
                <button type="submit" class="btn btn-white btn-lg"><i class="bi bi-chat-text"></i> {{ __('Send receipt by SMS') }}</button>
            </form>
        @endif
        <a href="{{ route('payments.receipt', $payment) }}" target="_blank" rel="noopener" class="btn btn-white"><i class="bi bi-file-earmark-pdf"></i> {{ __('A4 receipt') }}</a>
        <a href="{{ route('collector.dues') }}" class="btn btn-link">{{ __('Back to dues') }}</a>
    </div>
@endsection
