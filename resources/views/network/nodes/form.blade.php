@php
    $editing = $node->exists;
    $types = collect(App\Modules\Network\Models\NetworkNode::TYPES)->map(fn ($label) => __($label))->all();
@endphp
<x-offcanvas-form :title="$editing ? __('Edit equipment') : __('Add equipment')" :action="$editing ? route('nodes.update', $node) : route('nodes.store')" :method="$editing ? 'PUT' : 'POST'">
    <div class="row">
        <x-form.select name="type" :label="__('Type')" :options="$types" :value="$node->type" :tom="false" required class="col-sm-6 mb-3" />
        <x-form.input name="code" :label="__('Code')" :value="$node->code" class="col-sm-6 mb-3" />
    </div>
    <x-form.input name="name" :label="__('Name')" :value="$node->name" required />
    <x-form.select name="zone_id" :label="__('Zone')" :options="$zones" :value="$node->zone_id" :placeholder="__('Select zone')" />
    <x-form.select name="parent_id" :label="__('Connected from')" :options="$parents" :value="$node->parent_id" :placeholder="__('None')" :help="__('The equipment this one gets its line from.')" />
    <x-form.input name="total_ports" type="number" min="1" max="1024" :label="__('Total ports')" :value="$node->total_ports" />
    <x-form.input name="address" :label="__('Address')" :value="$node->address" />
    <div class="row">
        <x-form.input name="latitude" :label="__('Latitude')" :value="$node->latitude" inputmode="decimal" placeholder="24.8481" class="col-sm-6 mb-3" />
        <x-form.input name="longitude" :label="__('Longitude')" :value="$node->longitude" inputmode="decimal" placeholder="89.3730" class="col-sm-6 mb-3" />
    </div>
    <x-form.textarea name="notes" :label="__('Notes')" :value="$node->notes" rows="2" class="mb-0" />
</x-offcanvas-form>
