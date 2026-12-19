@php use App\Support\Format; use App\Modules\Billing\Models\Payment; @endphp
<x-offcanvas-form :title="__('Reject payment')" :action="route('payments.reject', $payment)" :submit="__('Reject')">
    <p class="mb-1"><span class="fw-medium">{{ $payment->receipt_no }}</span> · {{ Format::money($payment->amount) }}</p>
    <p class="small text-body-secondary mb-3">
        {{ $payment->subscriber->name ?? '' }} · {{ __(Payment::METHODS[$payment->method] ?? $payment->method) }} <code>{{ $payment->trx_id }}</code>
    </p>
    <x-form.textarea name="reason" :label="__('Reason')" rows="2" required :placeholder="__('e.g. Transaction not found in the merchant app')" class="mb-0" />
</x-offcanvas-form>
