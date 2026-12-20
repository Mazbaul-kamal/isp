<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Models\Employee;
use App\Modules\Accounts\Models\Payroll;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(private BillingService $billing, private BookkeepingService $books) {}

    public function pay(Employee $employee, string $month, int $accountId, string $deductions): Payroll
    {
        return DB::transaction(function () use ($employee, $month, $accountId, $deductions): Payroll {
            $employee->refreshForUpdate();
            if (Payroll::query()->where('employee_id', $employee->id)->where('month', $month)->exists()) {
                throw ValidationException::withMessages(['month' => __('Payroll has already been paid for this month.')]);
            }

            $start = Carbon::createFromFormat('!Y-m', $month);
            $end = $start->copy()->addMonth();
            $joined = Carbon::parse($employee->join_date);
            if ($joined->gte($end) || $joined->isFuture()) {
                throw ValidationException::withMessages(['month' => __('The employee had not joined in this period.')]);
            }
            $eligible = $this->billing->paisa(Payment::query()->where('source', 'collector')->where('status', Payment::STATUS_VERIFIED)
                ->where('collected_by', $employee->user_id)->where('collected_at', '>=', $start->max($joined))
                ->where('collected_at', '<', $end)->where('collected_at', '<=', now())->sum('amount'));
            $basic = $this->billing->paisa($employee->salary);
            if ($eligible > 999_999_999_999) {
                throw ValidationException::withMessages(['month' => __('Payroll amounts must fit the supported range and net pay cannot be negative.')]);
            }
            $rateBasisPoints = $this->billing->paisa($employee->commission_rate);
            $commission = intdiv($eligible * $rateBasisPoints + 5000, 10000);
            $net = $basic + $commission - $this->billing->paisa($deductions);
            if ($net < 0 || $net > 999_999_999_999) {
                throw ValidationException::withMessages(['deductions' => __('Payroll amounts must fit the supported range and net pay cannot be negative.')]);
            }

            $payroll = Payroll::query()->create([
                'employee_id' => $employee->id,
                'month' => $month,
                'basic' => $employee->salary,
                'commission_rate' => $employee->commission_rate,
                'eligible_collections' => $this->billing->taka($eligible),
                'commission' => $this->billing->taka($commission),
                'deductions' => $deductions,
                'net' => $this->billing->taka($net),
                'paid_at' => now(),
                'account_id' => $accountId,
            ]);
            $this->books->postSource($payroll, $accountId, 'expense', 'Salaries', $this->billing->taka(-$net),
                today()->toDateString(), $employee->zone_id, $month, auth()->id());

            return $payroll;
        }, 3);
    }
}
