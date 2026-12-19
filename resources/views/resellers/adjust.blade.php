@php use App\Support\Format; @endphp
<x-offcanvas-form :title="__('Adjust balance')" :action="route('resellers.adjust', $reseller)" :submit="__('Save adjustment')">
    <p class="mb-1"><span class="fw-medium">{{ $reseller->displayName() }}</span> · <code>{{ $reseller->code }}</code></p>
    <p class="small text-body-secondary mb-3">{{ __('Current balance') }}: <span class="fw-semibold">{{ Format::money($reseller->balance) }}</span></p>
    <div class="alert alert-info small">{{ __('Use this only to correct a mistake or settle an agreed amount. It is shown on the reseller statement with your note.') }}</div>
    <x-form.select name="direction" :label="__('Type')" :options="['add' => __('Add to balance'), 'deduct' => __('Take from balance')]" value="add" :tom="false" required />
    <x-form.input name="amount" type="number" min="0.01" step="0.01" :label="__('Amount')" icon="currency-exchange" required />
    <x-form.textarea name="note" :label="__('Reason')" rows="2" required class="mb-0" />
</x-offcanvas-form>
