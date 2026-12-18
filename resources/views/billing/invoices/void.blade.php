@php use App\Support\Format; @endphp
<x-offcanvas-form :title="__('Cancel invoice')" :action="route('invoices.void', $invoice)" :submit="__('Cancel invoice')">
    <div class="alert alert-warning small">
        {{ __('Payments on this bill become advance credit, and extra charges on it go back to the next bill. The subscriber\'s next bill starts from this period again.') }}
    </div>
    <p class="mb-3"><span class="fw-medium">{{ $invoice->number }}</span> · {{ $invoice->periodLabel() }} · {{ Format::money($invoice->total) }}</p>
    <x-form.textarea name="reason" :label="__('Reason')" rows="2" required class="mb-0" />
</x-offcanvas-form>
