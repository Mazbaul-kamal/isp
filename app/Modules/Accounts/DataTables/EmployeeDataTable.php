<?php

namespace App\Modules\Accounts\DataTables;

use App\Modules\Accounts\Models\Employee;
use App\Modules\Network\Models\Zone;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** @extends DataTable<Employee> */
class EmployeeDataTable extends DataTable
{
    public function title(): string
    {
        return __('Employees');
    }

    public function query(Request $request): Builder
    {
        return Employee::query()
            ->join('users', 'users.id', '=', 'employees.user_id')
            ->select('employees.*', 'users.name');
    }

    public function columns(): array
    {
        return [
            Column::make('name', __('Employee'))->column('users.name')->searchable()->orderable(),
            Column::make('designation', __('Designation'))->searchable(),
            Column::make('join_date', __('Join date'))->orderable()
                ->render(fn ($row) => e(Format::date($row->join_date))),
            Column::money('salary', __('Basic salary')),
            Column::make('commission_rate', __('Commission rate'))
                ->render(fn ($row) => e(num($row->commission_rate, 2).'%')),
            Column::make('actions', '')->notExportable()
                ->render(fn ($row) => view('accounts.employee-actions', ['employee' => $row])->render()),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('zone_id', __('Zone'), Zone::treeOptions())->using(fn (Builder $q, $value) => $q->where('employees.zone_id', $value)),
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
