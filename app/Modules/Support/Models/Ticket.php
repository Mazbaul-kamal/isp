<?php

namespace App\Modules\Support\Models;

use App\Models\User;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A complaint or service request, from a subscriber or a caller who is not one yet.
 *
 * @property int $id
 * @property string|null $number
 * @property int|null $subscriber_id
 * @property string|null $contact_name
 * @property string|null $contact_phone
 * @property int|null $zone_id
 * @property int|null $category_id
 * @property string $subject
 * @property string|null $description
 * @property string $channel
 * @property string $priority
 * @property string $status
 * @property int|null $assigned_to
 * @property Carbon|null $sla_due_at
 * @property Carbon|null $sla_breached_at
 * @property Carbon|null $first_response_at
 * @property Carbon|null $resolved_at
 * @property Carbon|null $closed_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property-read Subscriber|null $subscriber
 * @property-read Zone|null $zone
 * @property-read TicketCategory|null $category
 * @property-read User|null $assignee
 * @property-read User|null $creator
 */
#[Fillable(['subscriber_id', 'contact_name', 'contact_phone', 'zone_id', 'category_id', 'subject', 'description', 'channel', 'priority'])]
#[UseFactory(TicketFactory::class)]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public const STATUS_OPEN = 'open';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_ON_HOLD = 'on_hold';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_ASSIGNED => 'Assigned',
        self::STATUS_IN_PROGRESS => 'In progress',
        self::STATUS_ON_HOLD => 'On hold',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_CLOSED => 'Closed',
    ];

    /** Statuses that still need work. */
    public const ACTIVE_STATUSES = [self::STATUS_OPEN, self::STATUS_ASSIGNED, self::STATUS_IN_PROGRESS, self::STATUS_ON_HOLD];

    public const PRIORITIES = [
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent',
    ];

    /** The category's SLA hours are multiplied by this per priority. */
    public const PRIORITY_SLA_FACTOR = ['low' => 2.0, 'normal' => 1.0, 'high' => 0.5, 'urgent' => 0.25];

    public const CHANNELS = [
        'phone' => 'Phone call',
        'walk_in' => 'Office visit',
        'sms' => 'SMS',
        'portal' => 'Self-care portal',
        'field' => 'Field staff',
    ];

    protected function casts(): array
    {
        return [
            'sla_due_at' => 'datetime',
            'sla_breached_at' => 'datetime',
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['subject', 'category_id', 'priority', 'status', 'assigned_to'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('support');
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * @return BelongsTo<TicketCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<TicketUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(TicketUpdate::class)->orderBy('id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    /**
     * Past its SLA and still not resolved.
     */
    public function isOverdue(): bool
    {
        return $this->isActive() && $this->sla_due_at !== null && $this->sla_due_at->isPast();
    }

    /**
     * Resolved (or still open) later than the SLA allowed.
     */
    public function missedSla(): bool
    {
        if ($this->sla_due_at === null) {
            return false;
        }

        return ($this->resolved_at ?? now())->gt($this->sla_due_at);
    }

    public function contactName(): string
    {
        return $this->subscriber->name ?? $this->contact_name ?? '—';
    }

    public function contactPhone(): ?string
    {
        return $this->subscriber->phone ?? $this->contact_phone;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE_STATUSES)->whereNotNull('sla_due_at')->where('sla_due_at', '<', now());
    }
}
