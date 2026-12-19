@extends('layouts.app')
@php
    use App\Modules\Billing\Models\Invoice;
    use App\Modules\Billing\Models\Payment;
    use App\Modules\Subscribers\Models\Subscriber;
    use App\Support\Format;
    use App\Support\Html;
@endphp
@section('title', $subscriber->name)

@section('content')
    <x-page-header :title="$subscriber->name" :description="$subscriber->code.' · '.Format::digits((string) $subscriber->phone)"
        :breadcrumbs="[__('My Subscribers') => route('reseller.subscribers.index'), $subscriber->code => null]">
        <x-slot:actions>
            <a href="{{ route('reseller.subscribers.edit', $subscriber) }}" class="btn btn-white"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
            @if ($subscriber->status === Subscriber::STATUS_PENDING)
                <form method="POST" action="{{ route('reseller.subscribers.activate', $subscriber) }}" data-confirm="{{ __('Activate :name now? The first bill is made today.', ['name' => $subscriber->name]) }}">
                    @csrf
                    <button type="submit" class="btn btn-success"><i class="bi bi-play-circle"></i> {{ __('Activate') }}</button>
                </form>
            @endif
            @if ($quote['due'] > 0)
                <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('reseller.subscribers.renew.form', $subscriber) }}"><i class="bi bi-arrow-repeat"></i> {{ __('Renew') }}</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card class="stat-card-compact" :label="__('Status')" :value="__(Subscriber::STATUSES[$subscriber->status] ?? $subscriber->status)" icon="activity"
                :tone="$subscriber->status === Subscriber::STATUS_ACTIVE ? 'success' : ($subscriber->status === Subscriber::STATUS_EXPIRED ? 'danger' : 'warning')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card class="stat-card-compact" :label="__('Package')" :value="$subscriber->package?->speedLabel() ?? '—'" icon="speedometer" :hint="$subscriber->package?->localName()" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card class="stat-card-compact" :label="__('Expires')" :value="$subscriber->expires_at ? Format::date($subscriber->expires_at) : '—'" icon="calendar-event"
                :tone="$subscriber->expires_at?->isPast() ? 'danger' : 'info'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card class="stat-card-compact" :label="__('Due')" :value="Format::money($quote['due'] / 100)" icon="receipt" :tone="$quote['due'] > 0 ? 'danger' : 'success'"
                :hint="$quote['due'] > 0 ? __('Costs you :amount', ['amount' => Format::money($quote['cost'] / 100)]) : null" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-4">
            <x-card :title="__('Details')">
                <dl class="row small mb-0">
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('Address') }}</dt>
                    <dd class="col-7">{{ $subscriber->address }}</dd>
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('Zone') }}</dt>
                    <dd class="col-7">{{ $subscriber->zone?->localName() ?? '—' }}</dd>
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('PPPoE username') }}</dt>
                    <dd class="col-7">@if ($subscriber->pppoe_username)<code>{{ $subscriber->pppoe_username }}</code>@else — @endif</dd>
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('Router') }}</dt>
                    <dd class="col-7">{{ $subscriber->router->name ?? '—' }}</dd>
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('Connection date') }}</dt>
                    <dd class="col-7 mb-0">{{ $subscriber->connection_date ? Format::date($subscriber->connection_date) : '—' }}</dd>
                </dl>
            </x-card>
        </div>
        <div class="col-xl-8">
            <x-card flush :title="__('Bills')" class="mb-4">
                @if ($invoices->isEmpty())
                    <x-empty-state icon="receipt" :title="__('No bills yet')" :text="__('The first bill is made when the line is activated.')" />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th scope="col">{{ __('Invoice') }}</th><th scope="col">{{ __('Period') }}</th><th scope="col" class="text-end">{{ __('Total') }}</th><th scope="col" class="text-end">{{ __('Due') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
                            <tbody>
                                @foreach ($invoices as $invoice)
                                    <tr>
                                        <td class="fw-medium">{{ $invoice->number }}</td>
                                        <td class="small">{{ $invoice->periodLabel() }}</td>
                                        <td class="text-end text-nowrap">{{ Format::money($invoice->total) }}</td>
                                        <td class="text-end text-nowrap">{{ Format::money($invoice->due) }}</td>
                                        <td>{!! Html::badge($invoice->status, __(Invoice::STATUSES[$invoice->status] ?? $invoice->status)) !!}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
            <x-card flush :title="__('Payments')">
                @if ($payments->isEmpty())
                    <x-empty-state icon="cash-coin" :title="__('No payments yet')" />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th scope="col">{{ __('Receipt') }}</th><th scope="col">{{ __('Date') }}</th><th scope="col">{{ __('Method') }}</th><th scope="col" class="text-end">{{ __('Amount') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
                            <tbody>
                                @foreach ($payments as $payment)
                                    <tr>
                                        <td class="fw-medium">{{ $payment->receipt_no }}</td>
                                        <td class="small text-nowrap">{{ Format::date($payment->collected_at) }}</td>
                                        <td class="small">{{ __(Payment::METHODS[$payment->method] ?? $payment->method) }}</td>
                                        <td class="text-end text-nowrap">{{ Format::money($payment->amount) }}</td>
                                        <td>{!! Html::badge($payment->status, __(Payment::STATUSES[$payment->status] ?? $payment->status)) !!}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
