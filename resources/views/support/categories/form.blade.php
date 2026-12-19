@php $editing = $category->exists; @endphp
<x-offcanvas-form :title="$editing ? __('Edit category') : __('Add category')" :action="$editing ? route('ticket-categories.update', $category) : route('ticket-categories.store')" :method="$editing ? 'PUT' : 'POST'">
    <x-form.input name="name" :label="__('Name')" :value="$category->name" placeholder="No internet" required />
    <x-form.input name="name_bn" :label="__('Name (Bangla)')" :value="$category->name_bn" placeholder="ইন্টারনেট নেই" />
    <x-form.input name="sla_hours" type="number" min="1" max="720" :label="__('SLA (hours)')" :value="$category->sla_hours" required :help="__('Time allowed to resolve a normal-priority ticket.')" />
    <x-form.input name="sort_order" type="number" min="0" :label="__('Sort order')" :value="$category->sort_order ?? 0" />
    <x-form.switch name="is_active" :label="__('Active')" :checked="(bool) old('is_active', $category->is_active)" class="mb-0" />
</x-offcanvas-form>
