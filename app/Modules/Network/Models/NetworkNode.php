<?php

namespace App\Modules\Network\Models;

use Database\Factories\NetworkNodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Physical network: POP → OLT/switch → splitter → box. Subscribers connect to a box/port.
 *
 * @property int $id
 * @property string $type
 * @property string $name
 * @property string|null $code
 * @property int|null $total_ports
 */
#[Fillable(['type', 'zone_id', 'parent_id', 'name', 'code', 'total_ports', 'address', 'latitude', 'longitude', 'notes'])]
#[UseFactory(NetworkNodeFactory::class)]
class NetworkNode extends Model
{
    /** @use HasFactory<NetworkNodeFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public const TYPES = [
        'pop' => 'POP',
        'olt' => 'OLT',
        'switch' => 'Switch',
        'splitter' => 'Splitter',
        'box' => 'Box / ODB',
    ];

    public const ICONS = [
        'pop' => 'building',
        'olt' => 'hdd-rack',
        'switch' => 'diagram-3',
        'splitter' => 'bezier2',
        'box' => 'box-seam',
    ];

    protected function casts(): array
    {
        return ['total_ports' => 'integer', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('network');
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * @return BelongsTo<NetworkNode, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(NetworkNode::class, 'parent_id');
    }

    /**
     * @return HasMany<NetworkNode, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(NetworkNode::class, 'parent_id');
    }

    public function label(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type).': '.$this->name.($this->code ? ' ('.$this->code.')' : '');
    }
}
