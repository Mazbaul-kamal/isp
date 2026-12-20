<x-offcanvas-form :title="$employee->exists ? __('Edit employee') : __('Add employee')" :method="$employee->exists ? 'PUT' : 'POST'"
    :action="$employee->exists ? route('accounts.employees.update', $employee) : route('accounts.employees.store')">
    @unless($employee->exists)
        <x-form.select name="user_id" :label="__('Staff user')" :options="$staff" :placeholder="__('Select')" required />
    @endunless
    <x-form.input name="designation" :label="__('Designation')" :value="$employee->designation" maxlength="100" required />
    <x-form.select name="zone_id" :label="__('Payroll zone')" :options="$zones" :value="$employee->zone_id" :placeholder="__('Unassigned')" />
    <x-form.input name="join_date" type="date" :label="__('Join date')" :value="$employee->join_date ?? today()->toDateString()" required />
    <x-form.input name="salary" type="number" min="0" step="0.01" :label="__('Basic salary')" :value="$employee->salary" required />
    <x-form.input name="commission_rate" type="number" min="0" max="100" step="0.01" :label="__('Collector commission (%)')" :value="$employee->commission_rate ?? 0" required />
</x-offcanvas-form>
