<?php

namespace App\Modules\Subscribers\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $subscriber_id
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $reason
 * @property int|null $user_id
 * @property Carbon|null $created_at
 */
#[Fillable(['subscriber_id', 'from_status', 'to_status', 'reason', 'user_id'])]
class SubscriberStatusLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
