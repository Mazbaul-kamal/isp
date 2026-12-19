@extends('layouts.app')
@php
    use App\Support\Format;
    use App\Support\Html;
    use App\Modules\Billing\Models\Invoice;
    use App\Modules\Billing\Models\Payment;
    $subscriber = $invoice->subscriber;
@endphp
@section('title', __('Invoice').' '.$invoice->number)

@section('content')
    <x-page-header :title="__('Invoice').' '.$invoice->number" :breadcrumbs="[__('Invoices') => route('invoices.index'), $invoice->number => null]">
        <x-slot:actions>
            <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener" class="btn btn-white"><i class="bi bi-file-earmark-pdf"></i> {{ __('PDF') }}</a>
            @if (! $invoice->isVoid())
                @can('billing.void')
                    <button type="button" class="btn btn-white text-danger" data-remote-offcanvas="{{ route('invoices.void.form', $invoice) }}"><i class="bi bi-x-circle"></i> {{ __('Cancel invoice') }}</button>
                @endcan
            @endif
            @if ($invoice->isOpen() && $subscriber && ! $subscriber->trashed())
                @can('payments.collect')
                    <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('payments.create', $subscriber) }}"><i class="bi bi-cash-coin"></i> {{ __('Receive payment') }}</button>
                @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($invoice->isVoid())
        <div class="alert alert-secondary d-flex gap-2" role="alert">
            <i class="bi bi-x-circle"></i>
            <div>
                <div class="fw-medium">{{ __('This invoice was cancelled.') }}</div>
                <div class="small">{{ $invoice->void_reason }} · {{ Format::dateTime($invoice->voided_at) }}@if ($invoice->voider) · {{ $invoice->voider->name }}@endif</div>
            </div>
        </div>
    @elseif ($invoice->isOverdue())
        <div class="alert alert-danger d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle"></i>
            <div>{{ __('Overdue since :date.', ['date' => Format::date($invoice->due_date)]) }}</div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-8">
            <x-card flush :title="__('Bill items')">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr><th scope="col">{{ __('Description') }}</th><th scope="col" class="text-end">{{ __('Amount') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>
                                        <div>{{ $item->description }}</div>
                                        <div class="small text-body-secondary">{{ __(App\Modules\Billing\Models\InvoiceItem::TYPES[$item->type] ?? $item->type) }}</div>
                                    </td>
                                    <td class="text-end text-nowrap">{{ Format::money($item->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-group-divider">
                            @if ((float) $invoice->discount > 0)
                                <tr><td class="text-end text-body-secondary">{{ __('Subtotal') }}</td><td class="text-end text-nowrap">{{ Format::money($invoice->subtotal) }}</td></tr>
                                <tr><td class="text-end text-body-secondary">{{ __('Discount') }}</td><td class="text-end text-nowrap">− {{ Format::money($invoice->discount) }}</td></tr>
                            @endif
                            <tr><td class="text-end fw-semibold">{{ __('Total') }}</td><td class="text-end fw-semibold">{{ Format::money($invoice->total) }}</td></tr>
                            <tr><td class="text-end text-body-secondary">{{ __('Paid') }}</td><td class="text-end text-nowrap text-success">{{ Format::money($invoice->paid) }}</td></tr>
                            <tr><td class="text-end fw-semibold">{{ __('Due') }}</td><td class="text-end fw-semibold {{ (float) $invoice->due > 0 ? 'text-danger' : '' }}">{{ Format::money($invoice->due) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </x-card>

            <x-card flush :title="__('Payments')" class="mt-4">
                @if ($invoice->payments->isEmpty())
                    <x-empty-state icon="cash-coin" :title="__('No payment yet')" />
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Receipt') }}</th>
                                    <th scope="col">{{ __('Method') }}</th>
                                    <th scope="col">{{ __('Received by') }}</th>
                                    <th scope="col" class="text-end">{{ __('Applied to this bill') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoice->payments as $payment)
                                    <tr>
                                        <td><a href="{{ route('payments.receipt', $payment) }}" target="_blank" rel="noopener" class="fw-medium">{{ $payment->receipt_no }}</a><div class="small text-body-secondary">{{ Format::dateTime($payment->collected_at) }}</div></td>
                                        <td>{{ __(Payment::METHODS[$payment->method] ?? $payment->method) }}@if ($payment->trx_id)<div class="small"><code>{{ $payment->trx_id }}</code></div>@endif</td>
                                        <td class="small">{{ $payment->collector->name ?? '—' }}</td>
                                        <td class="text-end text-nowrap">{{ Format::money($payment->pivot->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <div class="col-xl-4">
            <x-card>
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="text-body-secondary small">{{ __('Due') }}</div>
                        <div class="fs-3 fw-semibold">{{ Format::money($invoice->due) }}</div>
                    </div>
                    {!! Html::badge($invoice->status, __(Invoice::STATUSES[$invoice->status] ?? $invoice->status)) !!}
                </div>
                <dl class="row small mb-0 detail-list">
                    <dt class="col-5">{{ __('Subscriber') }}</dt>
                    <dd class="col-7">
                        @if ($subscriber)
                            <a href="{{ route('subscribers.show', $subscriber) }}">{{ $subscriber->name }}</a>
                            <div><code>{{ $subscriber->code }}</code></div>
                        @else — @endif
                    </dd>
                    @if ($subscriber?->phone)
                        <dt class="col-5">{{ __('Mobile') }}</dt><dd class="col-7"><a href="tel:{{ $subscriber->phone }}">{{ Format::digits($subscriber->phone) }}</a></dd>
                    @endif
                    <dt class="col-5">{{ __('Period') }}</dt><dd class="col-7">{{ $invoice->periodLabel() }}</dd>
                    <dt class="col-5">{{ __('Due date') }}</dt><dd class="col-7">{{ Format::date($invoice->due_date) }}</dd>
                    <dt class="col-5">{{ __('Created') }}</dt><dd class="col-7">{{ Format::dateTime($invoice->created_at) }}<div class="text-body-secondary">{{ $invoice->creator->name ?? __('Automatic') }}</div></dd>
                    @if ($invoice->reminded_at)
                        <dt class="col-5">{{ __('Reminder sent') }}</dt><dd class="col-7">{{ Format::dateTime($invoice->reminded_at) }}</dd>
                    @endif
                </dl>
            </x-card>
        </div>
    </div>
@endsection
