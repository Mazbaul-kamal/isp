@php $editing = $zone->exists; @endphp
<x-offcanvas-form :title="$editing ? __('Edit zone') : __('Add zone')" :action="$editing ? route('zones.update', $zone) : route('zones.store')" :method="$editing ? 'PUT' : 'POST'">
    <x-form.input name="name" :label="__('Zone name')" :value="$zone->name" required />
    <x-form.input name="name_bn" :label="__('Name (Bangla)')" :value="$zone->name_bn" />
    <x-form.input name="code" :label="__('Code')" :value="$zone->code" :help="__('Short code used in subscriber IDs, e.g. SHZ.')" />
    <x-form.select name="parent_id" :label="__('Parent zone')" :options="$parents" :value="$zone->parent_id" :placeholder="__('None (top level)')" />
    <x-form.select name="upazila_id" :label="__('Upazila')" :options="$upazilas" :value="$zone->upazila_id" :placeholder="__('Select upazila')" />
    <x-form.textarea name="description" :label="__('Description')" :value="$zone->description" rows="2" />
    <input type="hidden" name="is_active" value="0">
    <x-form.switch name="is_active" :label="__('Active')" :checked="(bool) $zone->is_active" class="mb-0" />
</x-offcanvas-form>
