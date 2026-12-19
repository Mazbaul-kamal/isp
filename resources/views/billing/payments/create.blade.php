@php use App\Support\Format; use App\Modules\Billing\Models\Payment; @endphp
<x-offcanvas-form :title="__('Receive payment')" :action="route('payments.store', $subscriber)" :submit="__('Receive')">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <div class="fw-medium">{{ $subscriber->name }}</div>
            <div class="small text-body-secondary"><code>{{ $subscriber->code }}</code> · {{ $subscriber->package?->localName() ?? '—' }}</div>
        </div>
        <div class="text-end">
            <div class="small text-body-secondary">{{ __('Total due') }}</div>
            <div class="fw-semibold {{ $outstanding > 0 ? 'text-danger' : 'text-success' }}">{{ Format::money($outstanding) }}</div>
        </div>
    </div>

    @if ($openInvoices->isNotEmpty())
        <ul class="list-group list-group-flush small mb-3 border rounded">
            @foreach ($openInvoices as $open)
                <li class="list-group-item d-flex justify-content-between">
                    <span>{{ $open->number }} <span class="text-body-secondary">· {{ $open->periodLabel() }}</span></span>
                    <span>{{ Format::money($open->due) }}</span>
                </li>
            @endforeach
        </ul>
    @elseif ((float) $subscriber->balance > 0)
        <div class="alert alert-info small">{{ __('Advance balance: :amount. A payment now is kept as advance for the next bills.', ['amount' => Format::money($subscriber->balance)]) }}</div>
    @else
        <div class="alert alert-info small">{{ __('Nothing is due. A payment now is kept as advance for the next bills.') }}</div>
    @endif

    <div x-data="{ method: 'cash' }">
        <x-form.input name="amount" type="number" min="1" step="0.01" :label="__('Amount')" :value="$amount" icon="currency-exchange" required
            :help="__('Paid first to the oldest bill. Anything extra is kept as advance.')" />
        <x-form.select name="method" :label="__('Method')" :options="collect(Payment::METHODS)->only(Payment::COUNTER_METHODS)->map(fn ($m) => __($m))->all()" value="cash" :tom="false" required x-model="method" />
        <div x-show="method !== 'cash'" x-cloak>
            <x-form.input name="trx_id" :label="__('Transaction ID')" autocomplete="off" :help="__('Required for bKash, Nagad and Rocket. A transaction ID can only be used once.')" />
            <x-form.input name="sender_number" :label="__('Sender number')" inputmode="tel" placeholder="01XXXXXXXXX" />
            @cannot('payments.verify')
                <div class="alert alert-warning small">{{ __('Mobile banking and bank payments are added to the bill after the office verifies them.') }}</div>
            @endcannot
        </div>
        <x-form.input name="collected_at" :label="__('Received at')" data-datepicker="datetime" :value="now()->format('Y-m-d H:i')" />
        <x-form.input name="note" :label="__('Note')" class="mb-0" />
    </div>
</x-offcanvas-form>
