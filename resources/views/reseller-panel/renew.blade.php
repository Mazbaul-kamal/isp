@php use App\Support\Format; @endphp
<x-offcanvas-form :title="__('Renew subscriber')" :action="route('reseller.subscribers.renew', $subscriber)" :submit="__('Pay from balance')">
    <p class="mb-3"><span class="fw-medium">{{ $subscriber->name }}</span> · <code>{{ $subscriber->code }}</code></p>
    @if ($quote['due'] <= 0)
        <div class="alert alert-success small mb-0">{{ __('Nothing is due for :name.', ['name' => $subscriber->name]) }}</div>
    @else
        <ul class="list-group mb-3">
            @foreach ($quote['invoices'] as $invoice)
                <li class="list-group-item d-flex justify-content-between small">
                    <span>{{ $invoice->number }} <span class="text-body-secondary">· {{ $invoice->periodLabel() }}</span></span>
                    <span class="text-nowrap">{{ Format::money($invoice->due) }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="row mb-3">
            <dt class="col-7 fw-normal text-body-secondary">{{ __('Customer bill') }}</dt>
            <dd class="col-5 text-end text-nowrap mb-1">{{ Format::money($quote['due'] / 100) }}</dd>
            <dt class="col-7 fw-normal text-body-secondary">{{ __('Your commission') }}</dt>
            <dd class="col-5 text-end text-nowrap mb-1 text-success">−{{ Format::money($quote['commission'] / 100) }}</dd>
            <dt class="col-7">{{ __('Taken from your balance') }}</dt>
            <dd class="col-5 text-end text-nowrap mb-1 fw-semibold">{{ Format::money($quote['cost'] / 100) }}</dd>
            <dt class="col-7 fw-normal text-body-secondary">{{ __('Balance now') }}</dt>
            <dd class="col-5 text-end text-nowrap mb-0">{{ Format::money($reseller->balance) }}</dd>
        </dl>
        @if ($quote['cost'] / 100 > $reseller->spendable())
            <div class="alert alert-danger small mb-0">{{ __('Your balance is not enough. Please ask the office to recharge.') }}</div>
        @else
            <p class="small text-body-secondary mb-0">{{ __('The customer\'s bills are marked paid and an expired line is turned back on.') }}</p>
        @endif
    @endif
</x-offcanvas-form>
