@php
    use App\Modules\Inventory\Models\InventoryItem;
    $editing = $item->exists;
@endphp
<x-offcanvas-form :title="$editing ? __('Edit item') : __('Add item')" :action="$editing ? route('inventory.items.update', $item) : route('inventory.items.store')" :method="$editing ? 'PUT' : 'POST'">
    <x-form.input name="name" :label="__('Name')" :value="$item->name" placeholder="Huawei EG8141A5 ONU" required />
    <x-form.input name="name_bn" :label="__('Name (Bangla)')" :value="$item->name_bn" placeholder="হুয়াওয়ে ওএনইউ" />
    <div class="row g-3">
        <div class="col-6"><x-form.select name="category" :label="__('Category')" :options="array_map(fn ($l) => __($l), InventoryItem::CATEGORIES)" :value="$item->category" :tom="false" required /></div>
        <div class="col-6"><x-form.input name="sku" :label="__('SKU')" :value="$item->sku" placeholder="ONU-EG8141" /></div>
    </div>
    <div class="row g-3">
        <div class="col-6"><x-form.select name="unit" :label="__('Unit')" :options="array_map(fn ($l) => __($l), InventoryItem::UNITS)" :value="$item->unit" :tom="false" required :disabled="$locked" /></div>
        <div class="col-6"><x-form.input name="unit_cost" type="number" step="0.01" min="0" :label="__('Unit cost (৳)')" :value="$item->unit_cost" /></div>
    </div>
    @if ($locked)
        <input type="hidden" name="unit" value="{{ $item->unit }}">
        <input type="hidden" name="track_serial" value="{{ $item->track_serial ? 1 : 0 }}">
    @endif
    <x-form.switch name="track_serial" :label="__('Track serial numbers')" :checked="(bool) old('track_serial', $item->track_serial)" :disabled="$locked"
        :help="$locked ? __('Fixed once the item has stock history.') : __('For ONUs and routers: every unit is recorded by serial and MAC.')" />
    <x-form.input name="low_stock_level" type="number" min="0" :label="__('Low stock alert at')" :value="$item->low_stock_level" :help="__('Show a warning when the store has this many or fewer. 0 turns it off.')" />
    <x-form.input name="note" :label="__('Note')" :value="$item->note" />
    <x-form.switch name="is_active" :label="__('Active')" :checked="(bool) old('is_active', $item->is_active)" class="mb-0" />
</x-offcanvas-form>
