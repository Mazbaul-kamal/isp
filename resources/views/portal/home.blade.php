@extends('layouts.portal')
@php
    use App\Modules\Network\Models\Zone;
    use App\Modules\Subscribers\Models\Subscriber;
    use App\Modules\Billing\Models\Payment;
    use App\Support\Format;
    use App\Support\Html;
    $daysLeft = $subscriber->expires_at ? (int) today()->diffInDays($subscriber->expires_at, false) : null;
@endphp
@section('title', __('Home'))

@section('content')
    @foreach ($outages as $outage)
        <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-cone-striped"></i>
            <div class="min-w-0">
                <div class="fw-medium">{{ $outage->title }}</div>
                <div class="small">{{ $outage->message }}</div>
                @if ($outage->expected_end_at)<div class="small">{{ __('Expected fix :time', ['time' => Format::dateTime($outage->expected_end_at)]) }}</div>@endif
            </div>
        </div>
    @endforeach

    <div class="card portal-hero mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <div class="small">{{ __('Hello, :name', ['name' => $subscriber->name]) }}</div>
                    <div class="fs-4 fw-semibold">{{ $subscriber->package?->localName() ?? '—' }}</div>
                    <div class="small">{{ $subscriber->package?->speedLabel() }} · {{ $subscriber->code }}</div>
                </div>
                <span class="badge bg-white text-dark">{{ __(Subscriber::STATUSES[$subscriber->status] ?? $subscriber->status) }}</span>
            </div>
            <hr class="border-white opacity-50">
            <div class="row g-2">
                <div class="col-6">
                    <div class="small">{{ __('Valid till') }}</div>
                    <div class="fw-semibold">{{ $subscriber->expires_at ? Format::date($subscriber->expires_at) : '—' }}</div>
                    @if ($daysLeft !== null)
                        <div class="small">{{ $daysLeft >= 0 ? __(':days days left', ['days' => Format::number($daysLeft)]) : __('Expired :days days ago', ['days' => Format::number(-$daysLeft)]) }}</div>
                    @endif
                </div>
                <div class="col-6">
                    <div class="small">{{ __('Due') }}</div>
                    <div class="fw-semibold fs-5">{{ Format::money($outstanding) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6"><a href="{{ route('portal.pay') }}" class="btn btn-primary btn-lg w-100"><i class="bi bi-wallet2"></i> {{ __('Pay bill') }}</a></div>
        <div class="col-6">
            @if (Route::has('portal.tickets.create') && app(\App\Modules\Core\Services\ModuleRegistry::class)->isEnabled('support'))
                <a href="{{ route('portal.tickets.create') }}" class="btn btn-white btn-lg w-100"><i class="bi bi-headset"></i> {{ __('Report a problem') }}</a>
            @else
                <a href="{{ route('portal.invoices') }}" class="btn btn-white btn-lg w-100"><i class="bi bi-receipt"></i> {{ __('Bills') }}</a>
            @endif
        </div>
    </div>

    @foreach ($pendingPayments as $payment)
        <div class="alert alert-info small d-flex gap-2" role="status">
            <i class="bi bi-hourglass-split"></i>
            <span>{{ __(':amount by :method (:trx) is being checked.', ['amount' => Format::money($payment->amount), 'method' => Payment::METHODS[$payment->method] ?? $payment->method, 'trx' => $payment->trx_id]) }}</span>
        </div>
    @endforeach

    @if ($packageRequest)
        <div class="alert alert-info small d-flex gap-2" role="status">
            <i class="bi bi-arrow-up-circle"></i>
            <span>{{ __('Your request for :package is waiting for the office.', ['package' => $packageRequest->toPackage->localName()]) }}</span>
        </div>
    @endif

    <div class="d-flex align-items-center mb-2">
        <h2 class="fs-6 fw-semibold mb-0 flex-grow-1">{{ __('Unpaid bills') }}</h2>
        <a href="{{ route('portal.invoices') }}" class="small">{{ __('All bills') }}</a>
    </div>
    @if ($openInvoices->isEmpty())
        <x-empty-state icon="check2-circle" :title="__('No unpaid bills')" :text="__('Thank you for paying on time.')" class="mb-3" />
    @else
        <div class="list-group collector-list mb-3">
            @foreach ($openInvoices as $invoice)
                <a href="{{ route('portal.invoices.show', $invoice) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                    <span class="min-w-0">
                        <span class="d-block fw-medium">{{ Format::date($invoice->billing_month, 'F Y') }}</span>
                        <span @class(['small', 'text-danger' => $invoice->isOverdue(), 'text-body-secondary' => ! $invoice->isOverdue()])>{{ __('Pay by :date', ['date' => Format::date($invoice->due_date)]) }}</span>
                    </span>
                    <span class="fw-semibold text-nowrap">{{ Format::money($invoice->due) }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($openTickets->isNotEmpty())
        <h2 class="fs-6 fw-semibold mb-2">{{ __('Open complaints') }}</h2>
        <div class="list-group collector-list">
            @foreach ($openTickets as $ticket)
                <a href="{{ route('portal.tickets.show', $ticket) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                    <span class="min-w-0"><span class="d-block fw-medium text-truncate">{{ $ticket->subject }}</span><span class="small text-body-secondary">{{ $ticket->number }}</span></span>
                    {!! Html::badge($ticket->status, __(\App\Modules\Support\Models\Ticket::STATUSES[$ticket->status] ?? $ticket->status)) !!}
                </a>
            @endforeach
        </div>
    @endif
@endsection
