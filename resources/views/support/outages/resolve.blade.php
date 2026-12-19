@php use App\Support\Format; @endphp
<x-offcanvas-form :title="__('Service restored')" :action="route('outages.resolve', $outage)" :submit="__('Mark restored')">
    <p class="mb-1 fw-medium">{{ $outage->title }}</p>
    <p class="small text-body-secondary mb-3">{{ __('Since :time', ['time' => Format::dateTime($outage->starts_at)]) }}</p>
    <x-form.switch name="send_sms" :label="__('Tell customers by SMS')" :checked="true"
        :help="__(':count active subscribers in these zones will get the service-restored SMS.', ['count' => Format::number($recipients)])" class="mb-0" />
</x-offcanvas-form>
