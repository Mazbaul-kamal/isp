<?php

namespace App\Modules\Subscribers\Models;

use App\Models\User;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Zone;
use Database\Factories\ConnectionRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * New connection: request → survey → installation → charge → done (or cancelled).
 *
 * @property int $id
 * @property string|null $number
 * @property int|null $subscriber_id
 * @property string $name
 * @property string $phone
 * @property string|null $address
 * @property int|null $zone_id
 * @property int|null $package_id
 * @property string $stage
 * @property string $source
 * @property int|null $technician_id
 * @property string|null $survey_note
 * @property bool|null $feasible
 * @property Carbon|null $scheduled_at
 * @property string|null $installation_note
 * @property string $connection_charge
 * @property string $charge_paid
 * @property Carbon|null $charge_billed_at
 * @property string|null $notes
 * @property string|null $cancel_reason
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property-read Zone|null $zone
 * @property-read Package|null $package
 * @property-read User|null $technician
 * @property-read Subscriber|null $subscriber
 */
#[Fillable(['name', 'phone', 'address', 'zone_id', 'package_id', 'source', 'technician_id', 'survey_note', 'feasible', 'scheduled_at', 'installation_note', 'connection_charge', 'charge_paid', 'notes'])]
#[UseFactory(ConnectionRequestFactory::class)]
class ConnectionRequest extends Model
{
    /** @use HasFactory<ConnectionRequestFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /** Workflow stages in order. */
    public const STAGES = [
        'request' => 'Request',
        'survey' => 'Survey',
        'installation' => 'Installation',
        'charge' => 'Connection charge',
        'done' => 'Done',
    ];

    public const CANCELLED = 'cancelled';

    public const SOURCES = ['office' => 'Office', 'phone' => 'Phone', 'portal' => 'Portal', 'reseller' => 'Reseller', 'field' => 'Field staff'];

    protected function casts(): array
    {
        return [
            'feasible' => 'boolean',
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'charge_billed_at' => 'datetime',
            'connection_charge' => 'decimal:2',
            'charge_paid' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'phone', 'zone_id', 'package_id', 'stage', 'technician_id', 'feasible', 'scheduled_at', 'connection_charge', 'charge_paid', 'cancel_reason'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('subscribers');
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    public function isOpen(): bool
    {
        return ! in_array($this->stage, ['done', self::CANCELLED], true);
    }

    public function stageIndex(): int
    {
        $index = array_search($this->stage, array_keys(self::STAGES), true);

        return $index === false ? -1 : $index;
    }

    public function nextStage(): ?string
    {
        return array_keys(self::STAGES)[$this->stageIndex() + 1] ?? null;
    }

    public function chargeDue(): float
    {
        return max(0, (float) $this->connection_charge - (float) $this->charge_paid);
    }
}
