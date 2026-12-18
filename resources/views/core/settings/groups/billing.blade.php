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
