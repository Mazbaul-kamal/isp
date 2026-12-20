<?php

namespace Database\Factories;

use App\Modules\Accounts\Models\Account;
use App\Modules\Accounts\Models\Employee;
use App\Modules\Accounts\Models\Payroll;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payroll> */
class PayrollFactory extends Factory
{
    protected $model = Payroll::class;

    public function definition(): array
    {
        return ['employee_id' => Employee::factory(), 'account_id' => Account::factory(), 'month' => now()->format('Y-m'), 'basic' => 12000, 'commission' => 0, 'eligible_collections' => 0, 'commission_rate' => 0, 'deductions' => 0, 'net' => 12000, 'paid_at' => now()];
    }
}
