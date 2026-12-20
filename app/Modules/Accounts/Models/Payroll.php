<?php

namespace App\Modules\Accounts\Models;

use Database\Factories\PayrollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['employee_id', 'month', 'basic', 'commission', 'deductions', 'net', 'eligible_collections', 'commission_rate', 'paid_at', 'account_id'])]
#[UseFactory(PayrollFactory::class)]
class Payroll extends Model
{
    /** @use HasFactory<PayrollFactory> */
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return ['basic' => 'decimal:2', 'commission' => 'decimal:2', 'deductions' => 'decimal:2', 'net' => 'decimal:2', 'eligible_collections' => 'decimal:2', 'commission_rate' => 'decimal:2'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('accounts');
    }
}
