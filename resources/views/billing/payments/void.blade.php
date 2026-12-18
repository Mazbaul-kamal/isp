@php use App\Support\Format; @endphp
<x-offcanvas-form :title="__('Cancel payment')" :action="route('payments.void', $payment)" :submit="__('Cancel payment')">
    <div class="alert alert-warning small">
        {{ __('The amount is taken back from the bills it paid, and those bills become due again. The connection is not turned off until the bill is overdue.') }}
    </div>
    <p class="mb-1"><span class="fw-medium">{{ $payment->receipt_no }}</span> · {{ Format::money($payment->amount) }}</p>
    <p class="small text-body-secondary mb-3">{{ $payment->subscriber->name ?? '' }} · {{ Format::dateTime($payment->collected_at) }}</p>
    <x-form.textarea name="reason" :label="__('Reason')" rows="2" required class="mb-0" />
</x-offcanvas-form>
