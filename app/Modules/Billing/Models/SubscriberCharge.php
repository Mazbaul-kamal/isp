<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A one-off charge (ONU, cable, reconnection fee…) added to the next invoice.
 *
 * @property int $id
 * @property int $subscriber_id
 * @property string $type
 * @property string $description
 * @property string $amount
 * @property int|null $invoice_id
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property-read Invoice|null $invoice
 */
#[Fillable(['subscriber_id', 'type', 'description', 'amount', 'invoice_id', 'created_by'])]
class SubscriberCharge extends Model
{
    use LogsActivity, SoftDeletes;

    public const TYPES = [
        'equipment' => 'Equipment',
        'reconnection' => 'Reconnection fee',
        'other' => 'Other',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['type', 'description', 'amount'])->logOnlyDirty()->useLogName('billing');
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
