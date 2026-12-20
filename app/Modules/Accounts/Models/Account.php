<?php

namespace App\Modules\Accounts\Models;

use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['name', 'type', 'opening_balance', 'method'])]
#[UseFactory(AccountFactory::class)]
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory, LogsActivity;

    public function label(): string
    {
        return $this->method ? __($this->name) : $this->name;
    }

    /** @return array<int,string> */
    public static function options(): array
    {
        return self::query()->orderBy('name')->get()->mapWithKeys(fn (self $book): array => [$book->id => $book->label()])->all();
    }

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('accounts');
    }
}
