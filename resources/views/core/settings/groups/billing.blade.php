<x-card :title="__('Billing Rules')" :subtitle="__('How monthly invoices are generated and when unpaid lines are disconnected.')">
    <div class="row">
        <x-form.select name="cycle" :label="__('Billing cycle')" :value="$s['billing.cycle']" :tom="false" required class="col-md-6 mb-3"
            :options="['billing_day' => __('Each subscriber\'s own billing day'), 'fixed_date' => __('Same date for everyone')]" />
        <x-form.input name="fixed_day" type="number" min="1" max="28" :label="__('Billing date (for same date)')" :value="$s['billing.fixed_day']" required class="col-md-6 mb-3" />
        <x-form.input name="grace_days" type="number" min="0" max="30" :label="__('Grace days before disconnect')" :value="$s['billing.grace_days']" required class="col-md-4 mb-0" />
        <x-form.input name="invoice_prefix" :label="__('Invoice number prefix')" :value="$s['billing.invoice_prefix']" required class="col-md-4 mb-0" />
        <x-form.input name="receipt_prefix" :label="__('Receipt number prefix')" :value="$s['billing.receipt_prefix']" required class="col-md-4 mb-0" />
    </div>
</x-card>

<x-card :title="__('Disconnection & Reminders')" class="mt-3">
    <x-form.switch name="auto_disconnect" :label="__('Disconnect automatically when a bill is overdue')" :checked="(bool) old('auto_disconnect', $s['billing.auto_disconnect'])"
        :help="__('After the grace days the line is set to expired and turned off on the router. Paying the bill turns it back on at once.')" />
    <div class="row">
        <x-form.input name="reconnection_fee" type="number" min="0" step="1" :label="__('Reconnection fee')" :value="$s['billing.reconnection_fee']" :help="__('Added to the next bill when a disconnected line is turned back on. 0 = no fee.')" required class="col-md-6 mb-0" />
        <x-form.input name="reminder_days" type="number" min="0" max="15" :label="__('Reminder days before due date')" :value="$s['billing.reminder_days']" required class="col-md-6 mb-0" />
    </div>
</x-card>

<x-card :title="__('Billing SMS')" :subtitle="__('Placeholders: {name}, {code}, {amount}, {due}, {due_date}, {month}, {receipt}, {company}')" class="mt-3">
    @foreach (['invoice' => __('New bill SMS'), 'payment' => __('Payment received SMS'), 'reminder' => __('Due reminder SMS'), 'disconnect' => __('Disconnection SMS')] as $event => $label)
        <x-form.switch :name="'sms_'.$event" :label="$label" :checked="(bool) old('sms_'.$event, $s['billing.sms_'.$event])" class="mb-2" />
        <x-form.textarea :name="'sms_'.$event.'_template'" :value="$s['billing.sms_'.$event.'_template']" rows="2" required @class(['mb-0' => $loop->last]) />
    @endforeach
</x-card>
