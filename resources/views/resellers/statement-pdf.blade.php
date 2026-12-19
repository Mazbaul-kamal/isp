@php
    use App\Modules\Resellers\Models\ResellerTransaction;
    use App\Support\Format;
@endphp
<style>
    body { font-family: hindsiliguri; font-size: 9pt; color: #1e293b; }
    h1 { font-size: 15pt; margin: 0; color: #0B7A5A; }
    .muted { color: #64748b; }
    .box { border: 1px solid #e2e8f0; padding: 8px 10px; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
    table.items th { background: #f1f5f9; text-align: left; padding: 5px 6px; font-size: 8pt; border-bottom: 1px solid #cbd5e1; }
    table.items td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .right { text-align: right; }
    .plus { color: #0B7A5A; }
    .minus { color: #dc2626; }
    table.summary td { padding: 3px 8px; }
</style>
@include('pdf.header')

<table width="100%">
    <tr>
        <td width="60%" style="vertical-align: top;">
            <h1>{{ __('Reseller statement') }}</h1>
            <div class="muted">{{ Format::date($from) }} – {{ Format::date($to) }}</div>
        </td>
        <td width="40%" class="box" style="vertical-align: top;">
            <div style="font-weight: bold; font-size: 11pt;">{{ $reseller->company ?: $reseller->name }}</div>
            <div>{{ $reseller->code }}@if ($reseller->company) · {{ $reseller->name }}@endif</div>
            @if ($reseller->phone)<div>{{ __('Mobile') }}: {{ Format::digits($reseller->phone) }}</div>@endif
        </td>
    </tr>
</table>

<table width="100%" class="summary box" style="margin-top: 10px;">
    <tr>
        <td class="muted">{{ __('Opening balance') }}</td><td class="right">{{ Format::money($summary['opening']) }}</td>
        <td class="muted">{{ __('Recharged') }}</td><td class="right">{{ Format::money($summary['recharge']) }}</td>
        <td class="muted">{{ __('Renewals') }}</td><td class="right">{{ Format::money(abs($summary['renewal'])) }}</td>
    </tr>
    <tr>
        <td class="muted">{{ __('Commission earned') }}</td><td class="right">{{ Format::money($summary['earned']) }}</td>
        <td class="muted">{{ __('Refunds & adjustments') }}</td><td class="right">{{ Format::money($summary['refund'] + $summary['reversal'] + $summary['adjustment']) }}</td>
        <td style="font-weight: bold;">{{ __('Closing balance') }}</td><td class="right" style="font-weight: bold;">{{ Format::money($summary['closing']) }}</td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th>{{ __('Date') }}</th>
            <th>{{ __('Type') }}</th>
            <th>{{ __('Details') }}</th>
            <th class="right">{{ __('Commission') }}</th>
            <th class="right">{{ __('Amount') }}</th>
            <th class="right">{{ __('Balance') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($lines as $line)
            <tr>
                <td>{{ Format::dateTime($line->created_at) }}</td>
                <td>{{ __(ResellerTransaction::TYPES[$line->type] ?? $line->type) }}</td>
                <td>{{ $line->description }}@if ($line->reference) <span class="muted">({{ $line->reference }})</span>@endif</td>
                <td class="right">{{ (float) $line->commission != 0.0 ? Format::money($line->commission) : '—' }}</td>
                <td class="right {{ $line->isCredit() ? 'plus' : 'minus' }}">{{ $line->isCredit() ? '+' : '−' }}{{ Format::money(abs((float) $line->amount)) }}</td>
                <td class="right">{{ Format::money($line->balance_after) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted" style="text-align: center; padding: 14px;">{{ __('No transactions in this period.') }}</td></tr>
        @endforelse
    </tbody>
</table>
