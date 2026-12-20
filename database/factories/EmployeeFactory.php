<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Accounts\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'designation' => 'Collector', 'salary' => '12000.00', 'commission_rate' => '2.50', 'join_date' => now()->subYear()->toDateString()];
    }
}
