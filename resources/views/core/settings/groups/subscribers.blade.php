<x-card :title="__('Subscribers')" :subtitle="__('Defaults for new connections.')">
    <div class="row">
        <x-form.input name="code_prefix" :label="__('Subscriber ID prefix')" :value="$s['subscribers.code_prefix']" :help="__('IDs look like :example.', ['example' => $s['subscribers.code_prefix'].'00001'])" required class="col-md-4 mb-3" />
        <x-form.input name="connection_charge" type="number" min="0" step="0.01" :label="__('Default connection charge')" :value="$s['subscribers.connection_charge']" icon="currency-exchange" required class="col-md-4 mb-3" />
        <x-form.input name="shift_charge" type="number" min="0" step="0.01" :label="__('Default shifting charge')" :value="$s['subscribers.shift_charge']" icon="currency-exchange" required class="col-md-4 mb-0" />
    </div>
</x-card>
