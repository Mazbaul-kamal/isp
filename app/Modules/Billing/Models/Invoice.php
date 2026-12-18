<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Format;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A subscriber's bill for one service period.
 *
 * @property int $id
 * @property string|null $number
 * @property int $subscriber_id
 * @property Carbon $billing_month
 * @property Carbon $period_from
 * @property Carbon $period_to
 * @property string $subtotal
 * @property string $discount
 * @property string $total
 * @property string $paid
 * @property string $due
 * @property string $status
 * @property Carbon $due_date
 * @property Carbon|null $reminded_at
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property-read Subscriber|null $subscriber
 */
#[Fillable(['subscriber_id', 'billing_month', 'period_from', 'period_to', 'subtotal', 'discount', 'total', 'paid', 'due', 'status', 'due_date', 'notes', 'created_by'])]
#[UseFactory(InvoiceFactory::class)]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, LogsActivity;

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_PAID = 'paid';

    public const STATUS_VOID = 'void';

    public const STATUSES = [
        self::STATUS_UNPAID => 'Unpaid',
        self::STATUS_PARTIAL => 'Partly paid',
        self::STATUS_PAID => 'Paid',
        self::STATUS_VOID => 'Void',
    ];

    protected function casts(): array
    {
        return [
            'billing_month' => 'date',
            'period_from' => 'date',
            'period_to' => 'date',
            'due_date' => 'date',
            'reminded_at' => 'datetime',
            'voided_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid' => 'decimal:2',
            'due' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['number', 'total', 'status', 'void_reason'])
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
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * @return BelongsToMany<Payment, $this>
     */
    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'payment_allocations')->withPivot('amount')->withTimestamps();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isVoid(): bool
    {
        return $this->status === self::STATUS_VOID;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_UNPAID, self::STATUS_PARTIAL], true);
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->due_date->lt(Carbon::today());
    }

    public function periodLabel(): string
    {
        return Format::date($this->period_from).' – '.Format::date($this->period_to);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [self::STATUS_UNPAID, self::STATUS_PARTIAL]);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereIn('status', [self::STATUS_UNPAID, self::STATUS_PARTIAL])->whereDate('due_date', '<', Carbon::today());
    }
}
