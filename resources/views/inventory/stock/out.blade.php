<x-offcanvas-form :title="__('Stock out')" :action="route('inventory.items.stock-out.store', $item)" :submit="__('Write off')">
    <p class="small text-body-secondary">{{ $item->localName() }} · {{ __('In store now: :qty :unit', ['qty' => \App\Support\Format::number($item->stock_qty), 'unit' => $item->unitLabel()]) }}</p>
    @if ($item->track_serial)
        @if ($serials === [])
            <x-empty-state icon="upc-scan" :title="__('No serials in the store')" />
        @else
            <x-form.select name="serials[]" :label="__('Serials')" :options="$serials" multiple required />
        @endif
    @else
        <x-form.input name="qty" type="number" min="1" :max="$item->stock_qty" :label="__('Quantity (:unit)', ['unit' => $item->unitLabel()])" required />
    @endif
    <x-form.select name="reason" :label="__('Reason')" :options="$reasons" :placeholder="__('Select')" :tom="false" required />
    <x-form.input name="note" :label="__('Note')" required :help="__('Say what happened, for the audit trail.')" class="mb-0" />
</x-offcanvas-form>
