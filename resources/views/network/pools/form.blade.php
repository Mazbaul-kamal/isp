@php
    $editing = $pool->exists;
    $types = collect(App\Modules\Network\Models\IpPool::TYPES)->map(fn ($label) => __($label))->all();
@endphp
<x-offcanvas-form :title="$editing ? __('Edit IP pool') : __('Add IP pool')" :action="$editing ? route('pools.update', $pool) : route('pools.store')" :method="$editing ? 'PUT' : 'POST'">
    <x-form.select name="router_id" :label="__('Router')" :options="$routers" :value="$pool->router_id" :placeholder="__('Select router')" required />
    <div class="row">
        <x-form.input name="name" :label="__('Pool name')" :value="$pool->name" :help="__('Same name as on the router.')" required class="col-sm-6 mb-3" />
        <x-form.select name="type" :label="__('Type')" :options="$types" :value="$pool->type" :tom="false" required class="col-sm-6 mb-3" />
    </div>
    <div class="row">
        <x-form.input name="range_start" :label="__('First IP')" :value="$pool->range_start" placeholder="10.10.0.2" inputmode="decimal" required class="col-sm-6 mb-3" />
        <x-form.input name="range_end" :label="__('Last IP')" :value="$pool->range_end" placeholder="10.10.3.254" inputmode="decimal" required class="col-sm-6 mb-3" />
    </div>
    <x-form.input name="gateway" :label="__('Gateway')" :value="$pool->gateway" placeholder="10.10.0.1" inputmode="decimal" />
    <x-form.input name="static_ip_charge" type="number" step="0.01" min="0" :label="__('Monthly charge per static IP')" :value="$pool->static_ip_charge" icon="currency-exchange" :help="__('Only for static / public IP pools.')" />
    <x-form.textarea name="notes" :label="__('Notes')" :value="$pool->notes" rows="2" class="mb-0" />
</x-offcanvas-form>
