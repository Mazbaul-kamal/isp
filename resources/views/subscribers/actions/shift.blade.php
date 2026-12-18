<x-offcanvas-form :title="__('Shift address')" :action="route('subscribers.shift', $subscriber)" :submit="__('Shift')">
    <div class="mb-3 small">
        <div class="text-body-secondary">{{ __('Current address') }}</div>
        <div>{{ $subscriber->address ?: '—' }}</div>
    </div>
    <x-form.textarea name="address" :label="__('New address')" rows="2" required />
    <x-form.select name="zone_id" :label="__('Zone')" :options="$zones" :value="$subscriber->zone_id" required />
    <x-form.select name="network_node_id" :label="__('Box / ODB')" :options="$nodes" :value="$subscriber->network_node_id" :placeholder="__('Select')" />
    <div class="row">
        <x-form.input name="port" :label="__('Port')" :value="$subscriber->port" class="col-sm-4 mb-3" />
        <x-form.select name="router_id" :label="__('Router')" :options="$routers" :value="$subscriber->router_id" :placeholder="__('Select router')" class="col-sm-8 mb-3" />
    </div>
    <x-form.input name="charge" type="number" min="0" step="0.01" :label="__('Shifting charge')" :value="setting('subscribers.shift_charge', 0)" icon="currency-exchange" :help="__('Added to the next bill.')" />
    <x-form.input name="note" :label="__('Note')" class="mb-0" />
</x-offcanvas-form>
