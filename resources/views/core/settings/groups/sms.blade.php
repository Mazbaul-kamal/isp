<x-card :title="__('SMS Gateway')" :subtitle="__('Used for bill reminders, payment confirmations, OTP and notices.')">
    <div class="row">
        <x-form.select name="driver" :label="__('Provider')" :value="$s['sms.driver']" :options="collect($smsDrivers)->map(fn ($l) => __($l))->all()" :tom="false" required class="col-md-6 mb-3" />
        <x-form.input name="sender_id" :label="__('Sender ID / SID')" :value="$s['sms.sender_id']" class="col-md-6 mb-3" :help="__('Masking name or number approved by your provider.')" />
        <x-form.input name="api_key" type="password" :label="__('API key / token')" class="col-md-6 mb-3" autocomplete="off"
            :help="$s['sms.api_key'] ? __('A key is saved. Leave blank to keep it.') : __('Stored encrypted.')" />
        <x-form.input name="api_url" type="url" :label="__('API URL (optional)')" :value="$s['sms.api_url']" class="col-md-6 mb-0" :help="__('Leave blank to use the provider default.')" />
    </div>
</x-card>
