@php use App\Support\Format; @endphp
<x-offcanvas-form :title="__('Change package')" :action="route('subscribers.package', $subscriber)" :submit="__('Change package')">
    <div class="mb-3 small">
        <div class="text-body-secondary">{{ __('Current package') }}</div>
        <div class="fw-medium">{{ $subscriber->package?->localName() ?? '—' }} @if ($subscriber->package)· {{ $subscriber->package->speedLabel() }} · {{ Format::money($subscriber->package->price) }}@endif</div>
    </div>
    <x-form.select name="package_id" :label="__('New package')" required :placeholder="__('Select package')"
        :options="$packages->mapWithKeys(fn ($p) => [$p->id => $p->localName().' · '.$p->speedLabel().' · '.Format::money($p->price)])->all()"
        data-package-quote="{{ route('subscribers.package.quote', $subscriber) }}" data-quote-target="#package-quote" />
    <div class="alert alert-info small d-none" id="package-quote" role="status" aria-live="polite"></div>
    <x-form.input name="note" :label="__('Note')" class="mb-0" />
    <div class="form-text">{{ __('The new speed applies at once: the live session is reconnected.') }}</div>
</x-offcanvas-form>
