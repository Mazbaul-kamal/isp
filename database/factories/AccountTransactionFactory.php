<?php

namespace Database\Factories;

use App\Modules\Accounts\Models\Account;
use App\Modules\Accounts\Models\AccountTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountTransaction> */
class AccountTransactionFactory extends Factory
{
    protected $model = AccountTransaction::class;

    public function definition(): array
    {
        return ['account_id' => Account::factory(), 'type' => 'income', 'category' => 'Other income', 'amount' => 250, 'date' => today()->toDateString()];
    }
}
