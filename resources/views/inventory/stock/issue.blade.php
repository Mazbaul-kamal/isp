<x-offcanvas-form :title="__('Issue stock')" :action="route('inventory.items.issue.store', $item)" :submit="__('Issue')">
    <div x-data="{ target: '{{ old('target', 'technician') }}' }">
        <p class="small text-body-secondary">{{ $item->localName() }} · {{ __('In store now: :qty :unit', ['qty' => \App\Support\Format::number($item->stock_qty), 'unit' => $item->unitLabel()]) }}</p>
        <fieldset class="mb-3">
            <legend class="form-label fs-6">{{ __('Issue to') }}</legend>
            <div class="btn-group w-100" role="group">
                <input type="radio" class="btn-check" name="target" id="issue-tech" value="technician" x-model="target">
                <label class="btn btn-outline-primary" for="issue-tech"><i class="bi bi-person-badge"></i> {{ __('Technician') }}</label>
                <input type="radio" class="btn-check" name="target" id="issue-sub" value="subscriber" x-model="target">
                <label class="btn btn-outline-primary" for="issue-sub"><i class="bi bi-house"></i> {{ __('Subscriber') }}</label>
            </div>
        </fieldset>
        <div x-show="target === 'technician'">
            <x-form.select name="user_id" :label="__('Technician')" :options="$technicians" :placeholder="__('Select')" :help="__('Staff with the technician app stock permission.')" />
        </div>
        <div x-show="target === 'subscriber'" x-cloak>
            <x-form.select name="subscriber_id" :label="__('Subscriber')" :placeholder="__('Type to search…')" :data-remote="route('subscribers.lookup')" :help="__('Installed straight from the store, e.g. by office staff.')" />
        </div>
        @if ($item->track_serial)
            @if ($serials === [])
                <x-empty-state icon="upc-scan" :title="__('No serials in the store')" :text="__('Stock in first.')" />
            @else
                <x-form.select name="serials[]" :label="__('Serials')" :options="$serials" multiple required />
            @endif
        @else
            <x-form.input name="qty" type="number" min="1" :max="$item->stock_qty" :label="__('Quantity (:unit)', ['unit' => $item->unitLabel()])" required />
        @endif
        <x-form.input name="note" :label="__('Note')" class="mb-0" />
    </div>
</x-offcanvas-form>
