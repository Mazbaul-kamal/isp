@php
    use App\Modules\Resellers\Models\ResellerTransaction;
    use App\Support\Format;
@endphp
<x-offcanvas-form :title="__('Recharge balance')" :action="route('resellers.recharge', $reseller)" :submit="__('Recharge')" x-data="{ method: 'cash' }">
    <p class="mb-1"><span class="fw-medium">{{ $reseller->displayName() }}</span> · <code>{{ $reseller->code }}</code></p>
    <p class="small text-body-secondary mb-3">{{ __('Current balance') }}: <span class="fw-semibold">{{ Format::money($reseller->balance) }}</span></p>
    <x-form.input name="amount" type="number" min="1" step="0.01" :label="__('Amount')" icon="currency-exchange" required />
    <x-form.select name="method" :label="__('Paid by')" :options="collect(ResellerTransaction::RECHARGE_METHODS)->map(fn ($m) => __($m))->all()" value="cash" :tom="false" required x-model="method" />
    <div x-show="method !== 'cash'" x-cloak>
        <x-form.input name="reference" :label="__('Transaction ID / reference')" autocomplete="off" />
    </div>
    <x-form.input name="note" :label="__('Note')" class="mb-0" />
</x-offcanvas-form>
