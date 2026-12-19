<?php

namespace App\Modules\Resellers\Models;

use App\Models\User;
use App\Modules\Billing\Models\Payment;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line of a reseller statement. amount is signed: money in is positive, money out negative.
 *
 * @property int $id
 * @property int $reseller_id
 * @property string $type
 * @property string $amount
 * @property string $commission
 * @property string $balance_after
 * @property string|null $method
 * @property string|null $reference
 * @property string $description
 * @property int|null $subscriber_id
 * @property int|null $payment_id
 * @property int|null $user_id
 * @property Carbon|null $created_at
 * @property-read Subscriber|null $subscriber
 * @property-read User|null $user
 */
#[Fillable(['reseller_id', 'type', 'amount', 'commission', 'balance_after', 'method', 'reference', 'description', 'subscriber_id', 'payment_id', 'user_id'])]
class ResellerTransaction extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = [
        'recharge' => 'Recharge',
        'renewal' => 'Renewal',
        'commission' => 'Commission',
        'refund' => 'Refund',
        'reversal' => 'Commission reversal',
        'adjustment' => 'Adjustment',
    ];

    /** How the reseller paid us for a recharge. */
    public const RECHARGE_METHODS = [
        'cash' => 'Cash',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
        'bank' => 'Bank',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'commission' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Reseller, $this>
     */
    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isCredit(): bool
    {
        return (float) $this->amount >= 0;
    }
}
