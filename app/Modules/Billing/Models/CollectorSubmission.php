<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Cash a collector hands over to the office, with the payments it covers.
 *
 * @property int $id
 * @property string|null $number
 * @property int $collector_id
 * @property string $amount
 * @property int $payments_count
 * @property string $status
 * @property string|null $note
 * @property string|null $received_amount
 * @property int|null $received_by
 * @property Carbon|null $received_at
 * @property string|null $receive_note
 * @property Carbon|null $created_at
 * @property-read User|null $collector
 * @property-read User|null $receiver
 */
#[Fillable(['collector_id', 'amount', 'payments_count', 'status', 'note'])]
class CollectorSubmission extends Model
{
    use LogsActivity;

    public const STATUS_PENDING = 'pending';

    public const STATUS_RECEIVED = 'received';

    public const STATUSES = [
        self::STATUS_PENDING => 'Waiting',
        self::STATUS_RECEIVED => 'Received',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'received_amount' => 'decimal:2', 'received_at' => 'datetime', 'payments_count' => 'integer'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['number', 'amount', 'status', 'received_amount', 'receive_note'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('billing');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'submission_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Received minus expected: negative is a shortage.
     */
    public function difference(): float
    {
        return $this->received_amount === null ? 0.0 : round((float) $this->received_amount - (float) $this->amount, 2);
    }
}
