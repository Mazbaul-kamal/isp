<x-offcanvas-form :title="__('Stock in')" :action="route('inventory.items.stock-in.store', $item)" :submit="__('Add to store')">
    <p class="small text-body-secondary">{{ $item->localName() }} · {{ __('In store now: :qty :unit', ['qty' => \App\Support\Format::number($item->stock_qty), 'unit' => $item->unitLabel()]) }}</p>
    @if ($item->track_serial)
        <x-form.textarea name="serial_list" :label="__('Serial numbers')" rows="8" required class="font-monospace"
            :help="__('One unit per line. Add the MAC after a comma if you have it: HWTC1A2B3C4D, 48:57:02:AA:BB:CC')" />
    @else
        <x-form.input name="qty" type="number" min="1" :label="__('Quantity (:unit)', ['unit' => $item->unitLabel()])" required />
    @endif
    <x-form.select name="reason" :label="__('Source')" :options="$reasons" value="purchase" :tom="false" required />
    <x-form.input name="unit_cost" type="number" step="0.01" min="0" :label="__('Unit cost (৳)')" :value="$item->unit_cost" :help="__('Updates the item cost used for stock value.')" />
    <x-form.input name="reference" :label="__('Reference')" :placeholder="__('Supplier invoice / challan no.')" />
    <x-form.input name="note" :label="__('Note')" class="mb-0" />
</x-offcanvas-form>
