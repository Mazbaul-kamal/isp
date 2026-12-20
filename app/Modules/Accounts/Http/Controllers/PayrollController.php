<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Accounts\DataTables\EmployeeDataTable;
use App\Modules\Accounts\DataTables\PayrollDataTable;
use App\Modules\Accounts\Http\Requests\EmployeeRequest;
use App\Modules\Accounts\Http\Requests\PayrollRequest;
use App\Modules\Accounts\Models\Account;
use App\Modules\Accounts\Models\Employee;
use App\Modules\Accounts\Services\PayrollService;
use App\Modules\Network\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PayrollController extends Controller
{
    public function employees(Request $request, EmployeeDataTable $table): Response|View
    {
        return $table->respond($request) ?? view('accounts.employees', ['table' => $table]);
    }

    public function payroll(Request $request, PayrollDataTable $table): Response|View
    {
        return $table->respond($request) ?? view('accounts.payroll', ['table' => $table]);
    }

    public function create(): View
    {
        return view('accounts.employee-form', ['employee' => new Employee, 'zones' => Zone::treeOptions(),
            'staff' => User::query()->whereNull('reseller_id')->whereNotIn('id', Employee::query()->select('user_id'))->orderBy('name')->pluck('name', 'id')]);
    }

    public function store(EmployeeRequest $request): JsonResponse|RedirectResponse
    {
        Employee::query()->create($request->validated());

        return $this->done($request, __('Employee added.'), route('accounts.employees'));
    }

    public function edit(Employee $employee): View
    {
        return view('accounts.employee-form', ['employee' => $employee, 'zones' => Zone::treeOptions()]);
    }

    public function update(EmployeeRequest $request, Employee $employee): JsonResponse|RedirectResponse
    {
        $employee->update($request->validated());

        return $this->done($request, __('Changes saved.'), route('accounts.employees'));
    }

    public function payForm(Employee $employee): View
    {
        return view('accounts.pay-form', ['employee' => $employee, 'staff' => User::withTrashed()->findOrFail($employee->user_id), 'books' => Account::options()]);
    }

    public function pay(PayrollRequest $request, Employee $employee, PayrollService $payroll): JsonResponse|RedirectResponse
    {
        $payroll->pay($employee, $request->string('month')->toString(), $request->integer('account_id'), $request->string('deductions')->toString());

        return $this->done($request, __('Salary payment recorded.'), route('accounts.payroll'));
    }
}
