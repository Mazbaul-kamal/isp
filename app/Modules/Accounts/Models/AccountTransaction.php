<?php

namespace App\Modules\Accounts\Models;

use Database\Factories\AccountTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['account_id', 'type', 'category', 'amount', 'zone_id', 'date', 'reference', 'source_type', 'source_id', 'request_key', 'created_by'])]
#[UseFactory(AccountTransactionFactory::class)]
class AccountTransaction extends Model
{
    /** @use HasFactory<AccountTransactionFactory> */
    use HasFactory, LogsActivity;

    protected $table = 'transactions';

    public static function categoryLabel(string $category): string
    {
        return in_array($category, ['Transfer in', 'Transfer out', 'Subscriber collection', 'Collection reversal', 'Reseller recharge', 'Salaries', 'Bandwidth', 'Poles and fiber', 'Office expenses'], true) ? __($category) : $category;
    }

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('accounts');
    }
}
