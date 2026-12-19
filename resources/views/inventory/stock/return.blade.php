<x-offcanvas-form :title="__('Return to store')" :action="route('inventory.items.return.store', $item)" :submit="__('Receive')">
    <div x-data="{ source: '{{ old('source', 'technician') }}' }">
        <p class="small text-body-secondary">{{ $item->localName() }}</p>
        @if ($item->track_serial)
            @if ($serials === [])
                <x-empty-state icon="upc-scan" :title="__('Nothing to return')" :text="__('No serial of this item is with a technician or at a customer.')" />
            @else
                <x-form.select name="serials[]" :label="__('Serials')" :options="$serials" multiple required :help="__('Each serial comes back from whoever has it now.')" />
                <x-form.switch name="faulty" :label="__('Came back faulty')" :help="__('Faulty units are kept aside and not counted as usable stock until repaired.')" />
            @endif
        @else
            <fieldset class="mb-3">
                <legend class="form-label fs-6">{{ __('Return from') }}</legend>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="source" id="ret-tech" value="technician" x-model="source">
                    <label class="btn btn-outline-primary" for="ret-tech"><i class="bi bi-person-badge"></i> {{ __('Technician') }}</label>
                    <input type="radio" class="btn-check" name="source" id="ret-sub" value="subscriber" x-model="source">
                    <label class="btn btn-outline-primary" for="ret-sub"><i class="bi bi-house"></i> {{ __('Subscriber') }}</label>
                </div>
            </fieldset>
            <div x-show="source === 'technician'">
                <x-form.select name="user_id" :label="__('Technician')" :options="$holders" :placeholder="$holders === [] ? __('No technician is carrying this item') : __('Select')" />
            </div>
            <div x-show="source === 'subscriber'" x-cloak>
                <x-form.select name="subscriber_id" :label="__('Subscriber')" :placeholder="__('Type to search…')" :data-remote="route('subscribers.lookup')" />
            </div>
            <x-form.input name="qty" type="number" min="1" :label="__('Quantity (:unit)', ['unit' => $item->unitLabel()])" required />
        @endif
        <x-form.input name="note" :label="__('Note')" class="mb-0" />
    </div>
</x-offcanvas-form>
