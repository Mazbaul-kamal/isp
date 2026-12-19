<?php

namespace App\Modules\Resellers\Models;

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use Database\Factories\ResellerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A sub-ISP or agent that sells our lines to their own customers.
 *
 * The reseller keeps a prepaid balance with us. Renewing one of their subscribers
 * takes the wholesale price from that balance; when one of their subscribers pays
 * the office directly the reseller earns commission_rate % of it.
 *
 * @property int $id
 * @property string|null $code
 * @property string $name
 * @property string|null $company
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string $balance
 * @property string $credit_limit
 * @property string $commission_rate
 * @property bool $auto_renew
 * @property string $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 */
#[Fillable(['name', 'company', 'phone', 'email', 'address', 'credit_limit', 'commission_rate', 'auto_renew', 'status', 'notes'])]
#[UseFactory(ResellerFactory::class)]
class Reseller extends Model
{
    /** @use HasFactory<ResellerFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_SUSPENDED => 'Suspended',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'auto_renew' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('resellers');
    }

    /**
     * Login accounts of the reseller.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Subscriber, $this>
     */
    public function subscribers(): HasMany
    {
        return $this->hasMany(Subscriber::class);
    }

    /**
     * @return HasMany<ResellerPackagePrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ResellerPackagePrice::class);
    }

    /**
     * @return HasMany<ResellerTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(ResellerTransaction::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Balance plus the credit we allow, i.e. what the reseller can still spend.
     */
    public function spendable(): float
    {
        return (float) $this->balance + (float) $this->credit_limit;
    }

    public function displayName(): string
    {
        return $this->company ? $this->company.' ('.$this->name.')' : $this->name;
    }
}
