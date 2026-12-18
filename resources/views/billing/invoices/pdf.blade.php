@php
    use App\Support\Format;
    use App\Modules\Billing\Models\Invoice;
    use App\Modules\Billing\Models\Payment;
    $subscriber = $invoice->subscriber;
@endphp
<style>
    body { font-family: hindsiliguri; font-size: 9.5pt; color: #1e293b; }
    h1 { font-size: 16pt; margin: 0; color: #0B7A5A; }
    .muted { color: #64748b; }
    .box { border: 1px solid #e2e8f0; padding: 8px 10px; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
    table.items th { background: #f1f5f9; text-align: left; padding: 6px 8px; font-size: 8.5pt; border-bottom: 1px solid #cbd5e1; }
    table.items td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
    table.items td.amount, table.items th.amount { text-align: right; }
    table.totals { width: 100%; border-collapse: collapse; }
    table.totals td { padding: 4px 8px; }
    table.totals td.amount { text-align: right; }
    .grand td { font-weight: bold; border-top: 1px solid #1e293b; font-size: 11pt; }
    .stamp { font-size: 14pt; font-weight: bold; padding: 4px 12px; border: 2px solid; display: inline-block; }
    .stamp-paid { color: #0B7A5A; border-color: #0B7A5A; }
    .stamp-due { color: #dc2626; border-color: #dc2626; }
    .stamp-void { color: #64748b; border-color: #64748b; }
</style>
@include('pdf.header')

<table width="100%">
    <tr>
        <td width="60%" style="vertical-align: top;">
            <h1>{{ __('Invoice') }}</h1>
            <div class="muted">{{ __('Invoice') }} #{{ $invoice->number }}</div>
        </td>
        <td width="40%" style="text-align: right; vertical-align: top;">
            @if ($invoice->isVoid())
                <span class="stamp stamp-void">{{ __('Void') }}</span>
            @elseif ($invoice->status === Invoice::STATUS_PAID)
                <span class="stamp stamp-paid">{{ __('Paid') }}</span>
            @else
                <span class="stamp stamp-due">{{ __(Invoice::STATUSES[$invoice->status]) }}</span>
            @endif
        </td>
    </tr>
</table>

<table width="100%" style="margin-top: 10px;">
    <tr>
        <td width="55%" class="box" style="vertical-align: top;">
            <div class="muted" style="font-size: 8pt;">{{ __('Bill to') }}</div>
            <div style="font-weight: bold; font-size: 11pt;">{{ $subscriber->name ?? '—' }}</div>
            @if ($subscriber?->name_bn)<div>{{ $subscriber->name_bn }}</div>@endif
            <div>{{ __('Subscriber ID') }}: {{ $subscriber->code ?? '—' }}</div>
            @if ($subscriber?->phone)<div>{{ __('Mobile') }}: {{ Format::digits($subscriber->phone) }}</div>@endif
            @if ($subscriber?->address)<div>{{ $subscriber->address }}</div>@endif
            @if ($subscriber?->zone)<div class="muted">{{ $subscriber->zone->localName() }}</div>@endif
        </td>
        <td width="5%"></td>
        <td width="40%" class="box" style="vertical-align: top;">
            <table width="100%">
                <tr><td class="muted">{{ __('Bill date') }}</td><td style="text-align: right;">{{ Format::date($invoice->created_at) }}</td></tr>
                <tr><td class="muted">{{ __('Period') }}</td><td style="text-align: right;">{{ $invoice->periodLabel() }}</td></tr>
                <tr><td class="muted">{{ __('Due date') }}</td><td style="text-align: right; font-weight: bold;">{{ Format::date($invoice->due_date) }}</td></tr>
                @if ($subscriber?->package)
                    <tr><td class="muted">{{ __('Package') }}</td><td style="text-align: right;">{{ $subscriber->package->localName() }}</td></tr>
                @endif
            </table>
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr><th width="6%">#</th><th>{{ __('Description') }}</th><th class="amount" width="22%">{{ __('Amount') }}</th></tr>
    </thead>
    <tbody>
        @foreach ($invoice->items as $i => $item)
            <tr>
                <td>{{ Format::number($i + 1) }}</td>
                <td>{{ $item->description }}</td>
                <td class="amount">{{ Format::money($item->amount) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table width="100%" style="margin-top: 6px;"><tr><td width="55%"></td><td width="45%">
<table class="totals">
    @if ((float) $invoice->discount > 0)
        <tr><td>{{ __('Subtotal') }}</td><td class="amount">{{ Format::money($invoice->subtotal) }}</td></tr>
        <tr><td>{{ __('Discount') }}</td><td class="amount">− {{ Format::money($invoice->discount) }}</td></tr>
    @endif
    <tr class="grand"><td>{{ __('Total') }}</td><td class="amount">{{ Format::money($invoice->total) }}</td></tr>
    <tr><td>{{ __('Paid') }}</td><td class="amount">{{ Format::money($invoice->paid) }}</td></tr>
    <tr><td style="font-weight: bold;">{{ __('Due') }}</td><td class="amount" style="font-weight: bold;">{{ Format::money($invoice->due) }}</td></tr>
    @if ($previousDue > 0)
        <tr><td class="muted">{{ __('Previous bills due') }}</td><td class="amount">{{ Format::money($previousDue) }}</td></tr>
        <tr class="grand"><td>{{ __('Total payable') }}</td><td class="amount">{{ Format::money((float) $invoice->due + $previousDue) }}</td></tr>
    @endif
</table>
</td></tr></table>

@if ($invoice->payments->isNotEmpty())
    <div style="margin-top: 14px; font-weight: bold;">{{ __('Payments') }}</div>
    <table class="items" style="margin-top: 4px;">
        <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th>{{ __('Method') }}</th><th class="amount">{{ __('Amount') }}</th></tr></thead>
        <tbody>
            @foreach ($invoice->payments as $payment)
                <tr>
                    <td>{{ $payment->receipt_no }}</td>
                    <td>{{ Format::date($payment->collected_at) }}</td>
                    <td>{{ __(Payment::METHODS[$payment->method] ?? $payment->method) }} {{ $payment->trx_id }}</td>
                    <td class="amount">{{ Format::money($payment->pivot->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<div class="muted" style="margin-top: 18px; font-size: 8.5pt;">
    {{ __('Please pay by the due date to keep your connection on. Quote your subscriber ID :code when paying by bKash or Nagad.', ['code' => $subscriber->code ?? '']) }}
</div>
