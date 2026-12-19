@php
    use App\Support\Format;
    use App\Modules\Billing\Models\Payment;
    $subscriber = $payment->subscriber;
@endphp
<style>
    body { font-family: hindsiliguri; font-size: 8.5pt; color: #000; }
    .center { text-align: center; }
    .right { text-align: right; }
    .line { border-top: 1px dashed #000; margin: 4px 0; }
    td { padding: 1px 0; }
</style>
<div class="center" style="font-size: 11pt; font-weight: bold;">{{ setting('general.company_name') }}</div>
@if (setting('general.phone'))<div class="center">{{ setting('general.phone') }}</div>@endif
<div class="line"></div>
<div class="center" style="font-weight: bold;">{{ __('Money receipt') }}</div>
<table width="100%">
    <tr><td>{{ __('Receipt') }}</td><td class="right">{{ $payment->receipt_no }}</td></tr>
    <tr><td>{{ __('Date') }}</td><td class="right">{{ Format::dateTime($payment->collected_at) }}</td></tr>
    <tr><td>{{ __('Subscriber ID') }}</td><td class="right">{{ $subscriber->code ?? '—' }}</td></tr>
    <tr><td colspan="2">{{ $subscriber->name ?? '' }}</td></tr>
</table>
<div class="line"></div>
<table width="100%">
    @foreach ($payment->invoices as $invoice)
        <tr><td>{{ $invoice->number }}</td><td class="right">{{ Format::money($invoice->pivot->amount) }}</td></tr>
    @endforeach
    <tr><td>{{ __('Method') }}</td><td class="right">{{ __(Payment::METHODS[$payment->method] ?? $payment->method) }}</td></tr>
    @if ($payment->trx_id)
        <tr><td>{{ __('Transaction ID') }}</td><td class="right">{{ $payment->trx_id }}</td></tr>
    @endif
</table>
<div class="line"></div>
<table width="100%">
    <tr><td style="font-size: 11pt; font-weight: bold;">{{ __('Paid') }}</td><td class="right" style="font-size: 11pt; font-weight: bold;">{{ Format::money($payment->amount) }}</td></tr>
    <tr><td>{{ $outstanding > 0 ? __('Still due') : __('Advance balance') }}</td><td class="right">{{ Format::money($outstanding > 0 ? $outstanding : max(0, (float) ($subscriber->balance ?? 0))) }}</td></tr>
    <tr><td>{{ __('Received by') }}</td><td class="right">{{ $payment->collector->name ?? '—' }}</td></tr>
</table>
<div class="line"></div>
<div class="center">{{ __('Thank you') }}</div>
<div class="center" style="font-size: 7pt;">{{ config('app.product_name') }} · Designed &amp; Developed by Mkodex</div>
