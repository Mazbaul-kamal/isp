<?php

namespace App\Modules\Subscribers\Models;

use App\Models\User;
use App\Modules\Network\Models\Package;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A package upgrade/downgrade. prorata_amount > 0 is owed by the subscriber, < 0 is credit;
 * billing picks up rows with billed_at = null on the next invoice.
 *
 * @property int $id
 * @property int $subscriber_id
 * @property int|null $from_package_id
 * @property int|null $to_package_id
 * @property string $from_price
 * @property string $to_price
 * @property int $days_remaining
 * @property string $prorata_amount
 * @property Carbon|null $billed_at
 * @property string|null $note
 * @property Carbon|null $created_at
 */
#[Fillable(['subscriber_id', 'from_package_id', 'to_package_id', 'from_price', 'to_price', 'days_remaining', 'prorata_amount', 'billed_at', 'note', 'user_id'])]
class SubscriberPackageChange extends Model
{
    protected function casts(): array
    {
        return ['from_price' => 'decimal:2', 'to_price' => 'decimal:2', 'prorata_amount' => 'decimal:2', 'billed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function fromPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'from_package_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function toPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'to_package_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
