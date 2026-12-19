<?php

namespace App\Modules\Support\Models;

use App\Models\User;
use App\Modules\Network\Models\Zone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A known service problem in one or more zones (fiber cut, power, upstream), announced by SMS.
 *
 * @property int $id
 * @property string $title
 * @property string $message
 * @property Carbon $starts_at
 * @property Carbon|null $expected_end_at
 * @property Carbon|null $resolved_at
 * @property int $sms_count
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property-read User|null $creator
 */
#[Fillable(['title', 'message', 'starts_at', 'expected_end_at'])]
class Outage extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expected_end_at' => 'datetime',
            'resolved_at' => 'datetime',
            'sms_count' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['title', 'starts_at', 'expected_end_at', 'resolved_at'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('support');
    }

    /**
     * @return BelongsToMany<Zone, $this>
     */
    public function zones(): BelongsToMany
    {
        return $this->belongsToMany(Zone::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isActive(): bool
    {
        return $this->resolved_at === null;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }
}
