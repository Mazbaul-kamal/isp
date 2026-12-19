@php use App\Support\Format; @endphp
<x-offcanvas-form :title="__('Receive cash')" :action="route('submissions.receive', $submission)" :submit="__('Receive')">
    <div class="d-flex justify-content-between mb-3">
        <div>
            <div class="fw-medium">{{ $submission->collector->name ?? '' }}</div>
            <div class="small text-body-secondary">{{ $submission->number }} · {{ __(':count payments', ['count' => Format::number($submission->payments_count)]) }}</div>
        </div>
        <div class="text-end">
            <div class="small text-body-secondary">{{ __('Expected') }}</div>
            <div class="fw-semibold">{{ Format::money($submission->amount) }}</div>
        </div>
    </div>
    <x-form.input name="received_amount" type="number" min="0" step="0.01" :label="__('Amount received')" :value="$submission->amount" icon="currency-exchange" required
        :help="__('Count the cash and enter what you actually got.')" />
    <x-form.input name="receive_note" :label="__('Note')" :help="__('Required when the amount is different.')" class="mb-0" />
</x-offcanvas-form>
