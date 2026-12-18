<x-card :title="__('Network')" :subtitle="__('How Mkodex talks to your routers.')">
    <x-form.switch name="demo_mode" :label="__('Demo mode')" :checked="(bool) old('demo_mode', $s['network.demo_mode'])"
        :help="__('Routers are simulated and no real equipment is touched. Use this for training and demos only.')" />
    <x-form.input name="api_timeout" type="number" min="2" max="30" :label="__('Router API timeout')" :value="$s['network.api_timeout']" :help="__('Seconds to wait for a router before giving up.')" required class="col-md-4 mb-0" />
</x-card>
