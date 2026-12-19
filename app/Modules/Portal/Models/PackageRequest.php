<?php

namespace App\Modules\Portal\Models;

use App\Models\User;
use App\Modules\Network\Models\Package;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A subscriber's request (from the portal) to move to another package. Staff approve or reject it.
 *
 * @property int $id
 * @property int $subscriber_id
 * @property int|null $from_package_id
 * @property int $to_package_id
 * @property string|null $note
 * @property string $status
 * @property string|null $reject_reason
 * @property int|null $handled_by
 * @property Carbon|null $handled_at
 * @property Carbon|null $created_at
 * @property-read Subscriber $subscriber
 * @property-read Package|null $fromPackage
 * @property-read Package $toPackage
 * @property-read User|null $handler
 */
#[Fillable(['subscriber_id', 'from_package_id', 'to_package_id', 'note'])]
class PackageRequest extends Model
{
    use LogsActivity;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['to_package_id', 'status', 'reject_reason'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('portal');
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function fromPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'from_package_id');
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function toPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'to_package_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }
}
