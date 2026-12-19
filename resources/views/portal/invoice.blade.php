@extends('layouts.portal')
@php use App\Modules\Billing\Models\Invoice; use App\Modules\Billing\Models\Payment; use App\Support\Format; use App\Support\Html; @endphp
@section('title', $invoice->number)
@section('back', route('portal.invoices'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <div class="fw-semibold fs-5">{{ Format::date($invoice->billing_month, 'F Y') }}</div>
                    <div class="small text-body-secondary">{{ Format::date($invoice->period_from) }} – {{ Format::date($invoice->period_to) }}</div>
                </div>
                {!! Html::badge($invoice->status, __(Invoice::STATUSES[$invoice->status] ?? $invoice->status)) !!}
            </div>
            <table class="table table-sm mb-0">
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr><td>{{ $item->description }}</td><td class="text-end text-nowrap">{{ Format::money($item->amount) }}</td></tr>
                    @endforeach
                    @if ((float) $invoice->discount > 0)
                        <tr><td>{{ __('Discount') }}</td><td class="text-end text-nowrap">− {{ Format::money($invoice->discount) }}</td></tr>
                    @endif
                    <tr class="fw-semibold"><td>{{ __('Total') }}</td><td class="text-end text-nowrap">{{ Format::money($invoice->total) }}</td></tr>
                    <tr><td>{{ __('Paid') }}</td><td class="text-end text-nowrap">{{ Format::money($invoice->paid) }}</td></tr>
                    <tr class="fw-semibold"><td>{{ __('Due') }}</td><td class="text-end text-nowrap">{{ Format::money($invoice->due) }}</td></tr>
                </tbody>
            </table>
            <div class="small text-body-secondary mt-2">{{ __('Pay by :date', ['date' => Format::date($invoice->due_date)]) }}</div>
        </div>
    </div>
    <div class="d-flex gap-2">
        @if ((float) $invoice->due > 0)
            <a href="{{ route('portal.pay', ['amount' => $invoice->due]) }}" class="btn btn-primary flex-fill"><i class="bi bi-wallet2"></i> {{ __('Pay :amount', ['amount' => Format::money($invoice->due)]) }}</a>
        @endif
        <a href="{{ route('portal.invoices.pdf', $invoice) }}" class="btn btn-white flex-fill" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i> {{ __('Download PDF') }}</a>
    </div>
    @if ($invoice->payments->isNotEmpty())
        <h2 class="fs-6 fw-semibold mt-4 mb-2">{{ __('Payments') }}</h2>
        <div class="list-group collector-list">
            @foreach ($invoice->payments as $payment)
                <div class="list-group-item d-flex justify-content-between"><span>{{ Payment::METHODS[$payment->method] ?? $payment->method }} · {{ $payment->receipt_no }}</span><span>{{ Format::money($payment->pivot->amount) }}</span></div>
            @endforeach
        </div>
    @endif
@endsection
