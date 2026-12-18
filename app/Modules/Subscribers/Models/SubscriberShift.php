<?php

namespace App\Modules\Subscribers\Models;

use App\Models\User;
use App\Modules\Network\Models\Zone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $from_address
 * @property string|null $to_address
 * @property string $charge
 * @property Carbon|null $billed_at
 * @property string|null $note
 * @property Carbon|null $created_at
 */
#[Fillable(['subscriber_id', 'from_address', 'to_address', 'from_zone_id', 'to_zone_id', 'charge', 'billed_at', 'note', 'user_id'])]
class SubscriberShift extends Model
{
    protected function casts(): array
    {
        return ['charge' => 'decimal:2', 'billed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function fromZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'from_zone_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function toZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'to_zone_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
