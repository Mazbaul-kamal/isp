<x-offcanvas-form :title="__('Pay salary').' · '.$staff->name" :action="route('accounts.payroll.store', $employee)" :submit="__('Record salary payment')">
    <p>{{ __('Basic salary') }} <strong>{{ bdt($employee->salary) }}</strong> · {{ __('Commission rate') }} <strong>{{ num($employee->commission_rate, 2) }}%</strong></p>
    <x-form.input name="month" type="month" :label="__('Payroll month')" :value="now()->subMonthNoOverflow()->format('Y-m')" :max="now()->format('Y-m')" required />
    <x-form.select name="account_id" :label="__('Paid from')" :options="$books" :placeholder="__('Select')" required />
    <x-form.input name="deductions" type="number" min="0" step="0.01" value="0" :label="__('Deductions')" required />
    <p class="small text-body-secondary">{{ __('Commission uses verified field collections for the selected month as of payment. Paying posts the net salary to the selected book.') }}</p>
</x-offcanvas-form>
