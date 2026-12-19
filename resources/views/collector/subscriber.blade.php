@extends('layouts.field', ['fieldApp' => 'collector'])
@php use App\Support\Format; use App\Support\Html; use App\Modules\Billing\Models\Payment; @endphp
@section('title', $subscriber->localName())
@section('back', url()->previous() !== url()->current() ? url()->previous() : route('collector.dues'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex align-items-start gap-2 mb-2">
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold fs-5 text-truncate">{{ $subscriber->localName() }}</div>
                    <div class="small text-body-secondary">{{ $subscriber->code }} · {{ $subscriber->package?->localName() ?? '—' }}</div>
                </div>
                {!! Html::badge($subscriber->status) !!}
            </div>
            @if ($subscriber->address)
                <div class="small mb-2"><i class="bi bi-geo-alt me-1"></i>{{ $subscriber->address }}</div>
            @endif
            @if ($subscriber->phone)
                <a href="tel:{{ $subscriber->phone }}" class="btn btn-white w-100"><i class="bi bi-telephone"></i> {{ Format::digits($subscriber->phone) }}</a>
            @endif
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-body-secondary">{{ __('Total due') }}</span>
                <span class="fs-4 fw-semibold {{ $outstanding > 0 ? 'text-danger' : 'text-success' }}">{{ Format::money($outstanding) }}</span>
            </div>
            @foreach ($openInvoices as $invoice)
                <div class="d-flex justify-content-between small border-top py-2">
                    <span>{{ $invoice->periodLabel() }}</span>
                    <span class="text-nowrap">{{ Format::money($invoice->due) }}</span>
                </div>
            @endforeach
            @if ($openInvoices->isEmpty() && (float) $subscriber->balance > 0)
                <div class="small text-body-secondary">{{ __('Advance balance: :amount', ['amount' => Format::money($subscriber->balance)]) }}</div>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('collector.collect', $subscriber) }}" class="card mb-3" x-data="{ method: @js(old('method', 'cash')) }" novalidate>
        @csrf
        <div class="card-body">
            <h2 class="fs-6 fw-semibold mb-3">{{ __('Collect payment') }}</h2>
            <x-form.input name="amount" type="number" min="1" step="1" inputmode="decimal" :label="__('Amount')" :value="$amount" icon="currency-exchange" required class="mb-3 collector-amount" />
            <div class="btn-group w-100 mb-3" role="group" aria-label="{{ __('Method') }}">
                @foreach (['cash', 'bkash', 'nagad', 'rocket'] as $method)
                    <input type="radio" class="btn-check" name="method" id="m-{{ $method }}" value="{{ $method }}" x-model="method" @checked(old('method', 'cash') === $method)>
                    <label class="btn btn-outline-primary" for="m-{{ $method }}">{{ __(Payment::METHODS[$method]) }}</label>
                @endforeach
            </div>
            @error('method')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            <div x-show="method !== 'cash'" x-cloak>
                <x-form.input name="trx_id" :label="__('Transaction ID')" autocomplete="off" autocapitalize="characters" />
                <x-form.input name="sender_number" :label="__('Sender number')" inputmode="tel" placeholder="01XXXXXXXXX" />
                <div class="alert alert-warning small mb-3">{{ __('Mobile banking payments are added to the bill after the office verifies them.') }}</div>
            </div>
            <x-form.input name="note" :label="__('Note')" class="mb-3" />
            <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle"></i> {{ __('Collect') }}</button>
        </div>
    </form>

    @if ($recent->isNotEmpty())
        <h2 class="fs-6 fw-semibold mb-2">{{ __('Recent payments') }}</h2>
        <div class="list-group collector-list">
            @foreach ($recent as $payment)
                <div class="list-group-item d-flex justify-content-between small">
                    <span>{{ Format::date($payment->collected_at) }} · {{ __(Payment::METHODS[$payment->method] ?? $payment->method) }}<span class="d-block text-body-secondary">{{ $payment->collector->name ?? '' }}</span></span>
                    <span class="text-end"><span class="d-block text-nowrap">{{ Format::money($payment->amount) }}</span>{!! Html::badge($payment->status, __(Payment::STATUSES[$payment->status] ?? $payment->status)) !!}</span>
                </div>
            @endforeach
        </div>
    @endif
@endsection
