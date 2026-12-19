{{-- Billing tab of the subscriber profile: open charges, bills, payments and account statement. --}}
@php
    use App\Support\Format;
    use App\Support\Html;
    use App\Modules\Billing\Models\Invoice;
    use App\Modules\Billing\Models\Payment;
@endphp
<div class="d-flex flex-wrap gap-3 small mb-3">
    <div><span class="text-body-secondary">{{ __('Balance') }}:</span>
        <span class="fw-semibold {{ (float) $subscriber->balance < 0 ? 'text-danger' : 'text-success' }}">{{ Format::money($subscriber->balance) }}</span>
        <span class="text-body-secondary">({{ (float) $subscriber->balance < 0 ? __('due') : __('advance') }})</span>
    </div>
    @if ((float) $subscriber->monthly_discount > 0)
        <div><span class="text-body-secondary">{{ __('Monthly discount') }}:</span> {{ Format::money($subscriber->monthly_discount) }}</div>
    @endif
    <div><span class="text-body-secondary">{{ __('Billing day') }}:</span> {{ $subscriber->billing_day ? Format::number($subscriber->billing_day) : '—' }}</div>
</div>

@if ($charges->isNotEmpty())
    <h3 class="fs-6 fw-semibold mb-2">{{ __('Charges for the next bill') }}</h3>
    <ul class="list-group mb-4 small">
        @foreach ($charges as $charge)
            <li class="list-group-item d-flex align-items-center gap-2">
                <span class="flex-grow-1">{{ $charge->description }} <span class="text-body-secondary">· {{ __(App\Modules\Billing\Models\SubscriberCharge::TYPES[$charge->type] ?? $charge->type) }}</span></span>
                <span class="fw-medium">{{ Format::money($charge->amount) }}</span>
                @can('billing.charges')
                    <form method="POST" action="{{ route('charges.destroy', $charge) }}" data-confirm="{{ __('Remove this charge?') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-ghost text-danger"><i class="bi bi-trash"></i><span class="visually-hidden">{{ __('Remove') }}</span></button>
                    </form>
                @endcan
            </li>
        @endforeach
    </ul>
@endif

<div class="d-flex align-items-center mb-2">
    <h3 class="fs-6 fw-semibold mb-0 flex-grow-1">{{ __('Bills') }}</h3>
    <a href="{{ route('invoices.index', ['q' => $subscriber->code]) }}" class="small">{{ __('View all') }}</a>
</div>
@if ($invoices->isEmpty())
    <x-empty-state icon="receipt" :title="__('No bills yet')" :text="__('The first bill is created when the connection is activated.')" />
@else
    <div class="table-responsive mb-4">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">{{ __('Invoice') }}</th>
                    <th scope="col">{{ __('Period') }}</th>
                    <th scope="col" class="text-end">{{ __('Amount') }}</th>
                    <th scope="col" class="text-end">{{ __('Due') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                        <td class="small text-nowrap">{{ $invoice->periodLabel() }}</td>
                        <td class="text-end text-nowrap">{{ Format::money($invoice->total) }}</td>
                        <td class="text-end text-nowrap {{ (float) $invoice->due > 0 ? 'text-danger fw-medium' : 'text-body-secondary' }}">{{ Format::money($invoice->due) }}</td>
                        <td>{!! Html::badge($invoice->status, __(Invoice::STATUSES[$invoice->status] ?? $invoice->status)) !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<h3 class="fs-6 fw-semibold mb-2">{{ __('Payments') }}</h3>
@if ($payments->isEmpty())
    <x-empty-state icon="cash-coin" :title="__('No payments yet')" />
@else
    <div class="table-responsive mb-4">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">{{ __('Receipt') }}</th>
                    <th scope="col">{{ __('Method') }}</th>
                    <th scope="col">{{ __('Received by') }}</th>
                    <th scope="col" class="text-end">{{ __('Amount') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ $payment->receipt_no }}<div class="small text-body-secondary">{{ Format::dateTime($payment->collected_at) }}</div></td>
                        <td class="small">{{ __(Payment::METHODS[$payment->method] ?? $payment->method) }}@if ($payment->trx_id) · <code>{{ $payment->trx_id }}</code>@endif</td>
                        <td class="small">{{ $payment->collector->name ?? '—' }}</td>
                        <td class="text-end text-nowrap">{{ Format::money($payment->amount) }}</td>
                        <td>
                            {!! Html::badge($payment->status, __(Payment::STATUSES[$payment->status] ?? $payment->status)) !!}
                            @if (in_array($payment->status, [Payment::STATUS_VERIFIED, Payment::STATUS_PENDING], true))
                                <a href="{{ route('payments.receipt', $payment) }}" target="_blank" rel="noopener" class="btn btn-sm btn-ghost" title="{{ __('Receipt') }}"><i class="bi bi-file-earmark-pdf"></i><span class="visually-hidden">{{ __('Receipt') }}</span></a>
                            @endif
                            @if (! in_array($payment->status, [Payment::STATUS_VOID, Payment::STATUS_REJECTED], true))
                                @can('payments.void')
                                    <button type="button" class="btn btn-sm btn-ghost text-danger" data-remote-offcanvas="{{ route('payments.void.form', $payment) }}" title="{{ __('Cancel payment') }}"><i class="bi bi-x-circle"></i><span class="visually-hidden">{{ __('Cancel payment') }}</span></button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<h3 class="fs-6 fw-semibold mb-2">{{ __('Account statement') }}</h3>
@if ($ledger->isEmpty())
    <x-empty-state icon="journal-text" :title="__('No entries yet')" />
@else
    <div class="table-responsive table-scroll">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">{{ __('Date') }}</th>
                    <th scope="col">{{ __('Description') }}</th>
                    <th scope="col" class="text-end">{{ __('Bill') }}</th>
                    <th scope="col" class="text-end">{{ __('Paid') }}</th>
                    <th scope="col" class="text-end">{{ __('Balance') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ledger as $entry)
                    <tr>
                        <td class="small text-nowrap">{{ Format::date($entry->created_at) }}</td>
                        <td class="small">{{ $entry->description }}</td>
                        <td class="text-end text-nowrap">{{ $entry->type === 'debit' ? Format::money($entry->amount) : '' }}</td>
                        <td class="text-end text-nowrap text-success">{{ $entry->type === 'credit' ? Format::money($entry->amount) : '' }}</td>
                        <td class="text-end text-nowrap {{ (float) $entry->balance_after < 0 ? 'text-danger' : '' }}">{{ Format::money($entry->balance_after) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
