@extends('layouts.portal')
@php use App\Modules\Billing\Models\Invoice; use App\Support\Format; use App\Support\Html; @endphp
@section('title', __('Bills'))

@section('content')
    <ul class="nav nav-pills nav-fill mb-3">
        <li class="nav-item"><a class="nav-link active" aria-current="page" href="{{ route('portal.invoices') }}">{{ __('Bills') }}</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('portal.payments') }}">{{ __('Payments') }}</a></li>
    </ul>
    @if ($invoices->isEmpty())
        <x-empty-state icon="receipt" :title="__('No bills yet')" />
    @else
        <div class="list-group collector-list">
            @foreach ($invoices as $invoice)
                <a href="{{ route('portal.invoices.show', $invoice) }}" class="list-group-item list-group-item-action">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="fw-medium">{{ Format::date($invoice->billing_month, 'F Y') }}</span>
                        <span class="fw-semibold text-nowrap">{{ Format::money($invoice->total) }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 small text-body-secondary">
                        <span>{{ $invoice->number }}</span>
                        {!! Html::badge($invoice->status, __(Invoice::STATUSES[$invoice->status] ?? $invoice->status)) !!}
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-3">{{ $invoices->links() }}</div>
    @endif
@endsection
