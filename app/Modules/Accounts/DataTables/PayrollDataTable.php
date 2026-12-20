<?php

namespace App\Modules\Accounts\DataTables;

use App\Modules\Accounts\Models\Payroll;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** @extends DataTable<Payroll> */
class PayrollDataTable extends DataTable
{
    public function title(): string
    {
        return __('Payroll');
    }

    public function query(Request $request): Builder
    {
        return Payroll::query()->join('employees', 'employees.id', '=', 'payrolls.employee_id')
            ->join('users', 'users.id', '=', 'employees.user_id')
            ->join('accounts', 'accounts.id', '=', 'payrolls.account_id')
            ->select('payrolls.*', 'users.name', 'accounts.name as book', 'accounts.method');
    }

    public function columns(): array
    {
        return [
            Column::make('month', __('Payroll month'))->searchable()->orderable(),
            Column::make('name', __('Employee'))->column('users.name')->searchable()->orderable(),
            Column::money('basic', __('Basic salary')),
            Column::money('eligible_collections', __('Eligible collections')),
            Column::make('commission_rate', __('Commission rate'))
                ->render(fn ($row) => e(num($row->commission_rate, 2).'%')),
            Column::money('commission', __('Commission')),
            Column::money('deductions', __('Deductions')),
            Column::money('net', __('Net pay')),
            Column::make('book', __('Paid from'))
                ->render(fn ($row) => e($row->method ? __($row->book) : $row->book)),
            Column::make('paid_at', __('Paid on'))->orderable()
                ->render(fn ($row) => e(Format::date($row->paid_at))),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::dateRange('paid_at', __('Paid on')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['id', 'desc'];
    }
}
