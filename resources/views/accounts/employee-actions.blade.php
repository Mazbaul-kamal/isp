@can('payroll.manage')
    <div class="d-flex gap-1 justify-content-end">
        <button class="btn btn-sm btn-white text-nowrap" type="button" data-remote-offcanvas="{{ route('accounts.payroll.create', $employee) }}">{{ __('Pay salary') }}</button>
        <button class="btn btn-sm btn-white" type="button" data-remote-offcanvas="{{ route('accounts.employees.edit', $employee) }}">{{ __('Edit') }}</button>
    </div>
@endcan
