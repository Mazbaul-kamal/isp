<x-offcanvas-form :title="__('Reject request')" :action="route('package-requests.reject', $packageRequest)" :submit="__('Reject')">
    <p class="small text-body-secondary">{{ $packageRequest->subscriber->name }} · {{ $packageRequest->fromPackage?->localName() ?? '—' }} → {{ $packageRequest->toPackage->localName() }}</p>
    <x-form.input name="reason" :label="__('Reason')" required :help="__('Sent to the customer by SMS if that SMS is on in Settings → Self-care portal.')" class="mb-0" />
</x-offcanvas-form>
