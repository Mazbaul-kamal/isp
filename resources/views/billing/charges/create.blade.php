@php use App\Modules\Billing\Models\SubscriberCharge; @endphp
<x-offcanvas-form :title="__('Add charge')" :action="route('charges.store', $subscriber)" :submit="__('Add charge')">
    <p class="mb-3"><span class="fw-medium">{{ $subscriber->name }}</span> · <code>{{ $subscriber->code }}</code></p>
    <x-form.select name="type" :label="__('Type')" :options="collect(SubscriberCharge::TYPES)->map(fn ($t) => __($t))->all()" value="equipment" :tom="false" required />
    <x-form.input name="description" :label="__('Description')" :placeholder="__('e.g. ONU replacement')" required />
    <x-form.input name="amount" type="number" min="1" step="0.01" :label="__('Amount')" icon="currency-exchange" required :help="__('Added to the next bill.')" class="mb-0" />
</x-offcanvas-form>
