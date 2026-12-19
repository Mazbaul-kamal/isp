<x-card :title="__('Payments from the portal')" :subtitle="__('Customers send money to these numbers and submit the transaction ID. Billing staff verify it in Payment verification. Leave a number empty to hide that wallet.')">
    <div class="row g-3">
        <div class="col-md-4"><x-form.input name="bkash_number" :label="__('bKash number')" :value="$s['portal.bkash_number']" placeholder="01XXXXXXXXX" inputmode="numeric" /></div>
        <div class="col-md-4"><x-form.input name="nagad_number" :label="__('Nagad number')" :value="$s['portal.nagad_number']" placeholder="01XXXXXXXXX" inputmode="numeric" /></div>
        <div class="col-md-4"><x-form.input name="rocket_number" :label="__('Rocket number')" :value="$s['portal.rocket_number']" placeholder="01XXXXXXXXXX" inputmode="numeric" /></div>
    </div>
    <x-form.textarea name="payment_note" :label="__('Payment instructions')" :value="$s['portal.payment_note']" rows="2" :help="__('Shown above the payment form, e.g. Send Money (personal) or Payment (merchant), and the reference to write.')" class="mb-0" />
</x-card>

<x-card :title="__('Sign-in and requests')" class="mt-3">
    <x-form.textarea name="otp_template" :label="__('Sign-in code SMS')" :value="$s['portal.otp_template']" rows="2" required :help="__('Placeholders: {code}, {minutes}, {company}')" />
    <x-form.switch name="package_requests" :label="__('Customers can ask for a package change')" :checked="(bool) old('package_requests', $s['portal.package_requests'])" :help="__('Requests appear under Customers → Package requests. Reseller customers ask their reseller instead.')" />
    @foreach (['approved' => __('Package approved SMS'), 'rejected' => __('Package rejected SMS')] as $event => $label)
        <x-form.switch :name="'sms_package_'.$event" :label="$label" :checked="(bool) old('sms_package_'.$event, $s['portal.sms_package_'.$event])" class="mb-2" />
        <x-form.textarea :name="'sms_package_'.$event.'_template'" :value="$s['portal.sms_package_'.$event.'_template']" rows="2" required @class(['mb-0' => $loop->last]) :help="$loop->last ? __('Placeholders: {name}, {package}, {reason}, {company}') : null" />
    @endforeach
</x-card>
