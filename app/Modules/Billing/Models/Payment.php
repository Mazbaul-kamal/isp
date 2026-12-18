<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Money received from a subscriber. Verified payments are allocated to open invoices,
 * oldest first; whatever is left is advance credit.
 *
 * @property int $id
 * @property string|null $receipt_no
 * @property int $subscriber_id
 * @property string $amount
 * @property string $method
 * @property string|null $trx_id
 * @property string|null $sender_number
 * @property string $status
 * @property int|null $collected_by
 * @property int|null $verified_by
 * @property Carbon|null $collected_at
 * @property Carbon|null $verified_at
 * @property string|null $note
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 * @property Carbon|null $created_at
 * @property-read Subscriber|null $subscriber
 * @property-read User|null $collector
 */
#[Fillable(['subscriber_id', 'amount', 'method', 'trx_id', 'sender_number', 'status', 'collected_by', 'verified_by', 'collected_at', 'verified_at', 'note'])]
#[UseFactory(PaymentFactory::class)]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, LogsActivity;

    public const METHODS = [
        'cash' => 'Cash',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
        'bank' => 'Bank',
    ];

    /** Methods that carry a transaction ID. */
    public const WALLETS = ['bkash', 'nagad', 'rocket', 'bank'];

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_VOID = 'void';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_VERIFIED => 'Verified',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_VOID => 'Void',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'collected_at' => 'datetime',
            'verified_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['receipt_no', 'amount', 'method', 'trx_id', 'status', 'void_reason'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('billing');
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * @return BelongsToMany<Invoice, $this>
     */
    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class, 'payment_allocations')->withPivot('amount')->withTimestamps();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }
}
