@php
    use App\Support\Format;
    use App\Modules\Billing\Models\Payment;
    $subscriber = $payment->subscriber;
@endphp
<style>
    body { font-family: hindsiliguri; font-size: 10pt; color: #1e293b; }
    h1 { font-size: 16pt; margin: 0; color: #0B7A5A; }
    .muted { color: #64748b; }
    .box { border: 1px solid #e2e8f0; padding: 8px 10px; }
    .amount { font-size: 20pt; font-weight: bold; color: #0B7A5A; }
    table.rows { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.rows th { background: #f1f5f9; text-align: left; padding: 6px 8px; font-size: 8.5pt; border-bottom: 1px solid #cbd5e1; }
    table.rows td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
    .right { text-align: right; }
    .stamp { font-size: 13pt; font-weight: bold; padding: 3px 10px; border: 2px solid; }
</style>
@include('pdf.header')

<table width="100%">
    <tr>
        <td width="60%"><h1>{{ __('Money receipt') }}</h1><div class="muted">{{ __('Receipt') }} #{{ $payment->receipt_no }}</div></td>
        <td width="40%" class="right">
            @if ($payment->status === Payment::STATUS_VERIFIED)
                <span class="stamp" style="color: #0B7A5A; border-color: #0B7A5A;">{{ __('Paid') }}</span>
            @else
                <span class="stamp" style="color: #b45309; border-color: #b45309;">{{ __(Payment::STATUSES[$payment->status] ?? $payment->status) }}</span>
            @endif
        </td>
    </tr>
</table>

<table width="100%" style="margin-top: 10px;">
    <tr>
        <td width="55%" class="box" style="vertical-align: top;">
            <div class="muted" style="font-size: 8pt;">{{ __('Received from') }}</div>
            <div style="font-weight: bold; font-size: 11pt;">{{ $subscriber->name ?? '—' }}</div>
            <div>{{ __('Subscriber ID') }}: {{ $subscriber->code ?? '—' }}</div>
            @if ($subscriber?->phone)<div>{{ __('Mobile') }}: {{ Format::digits($subscriber->phone) }}</div>@endif
            @if ($subscriber?->address)<div>{{ $subscriber->address }}</div>@endif
        </td>
        <td width="5%"></td>
        <td width="40%" class="box" style="vertical-align: top;">
            <div class="muted" style="font-size: 8pt;">{{ __('Amount') }}</div>
            <div class="amount">{{ Format::money($payment->amount) }}</div>
            <table width="100%" style="margin-top: 4px;">
                <tr><td class="muted">{{ __('Date') }}</td><td class="right">{{ Format::dateTime($payment->collected_at) }}</td></tr>
                <tr><td class="muted">{{ __('Method') }}</td><td class="right">{{ __(Payment::METHODS[$payment->method] ?? $payment->method) }}</td></tr>
                @if ($payment->trx_id)
                    <tr><td class="muted">{{ __('Transaction ID') }}</td><td class="right">{{ $payment->trx_id }}</td></tr>
                @endif
                <tr><td class="muted">{{ __('Received by') }}</td><td class="right">{{ $payment->collector->name ?? '—' }}</td></tr>
            </table>
        </td>
    </tr>
</table>

@if ($payment->invoices->isNotEmpty())
    <table class="rows">
        <thead><tr><th>{{ __('Paid for') }}</th><th>{{ __('Period') }}</th><th class="right">{{ __('Amount') }}</th></tr></thead>
        <tbody>
            @foreach ($payment->invoices as $invoice)
                <tr>
                    <td>{{ __('Invoice') }} {{ $invoice->number }}</td>
                    <td>{{ $invoice->periodLabel() }}</td>
                    <td class="right">{{ Format::money($invoice->pivot->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<table width="100%" style="margin-top: 12px;">
    <tr>
        <td class="muted">{{ $outstanding > 0 ? __('Still due') : __('Advance balance') }}</td>
        <td class="right" style="font-weight: bold;">{{ Format::money($outstanding > 0 ? $outstanding : max(0, (float) ($subscriber->balance ?? 0))) }}</td>
    </tr>
</table>

<table width="100%" style="margin-top: 50px;">
    <tr>
        <td width="60%"></td>
        <td width="40%" style="border-top: 1px solid #94a3b8; text-align: center; padding-top: 4px;" class="muted">{{ __('Authorised signature') }}</td>
    </tr>
</table>
