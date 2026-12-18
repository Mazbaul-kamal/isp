<?php

namespace App\Modules\Network\Models;

use Database\Factories\IpPoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $router_id
 * @property string $name
 * @property string $type
 * @property string $range_start
 * @property string $range_end
 * @property string $static_ip_charge
 */
#[Fillable(['router_id', 'name', 'type', 'range_start', 'range_end', 'gateway', 'static_ip_charge', 'notes'])]
#[UseFactory(IpPoolFactory::class)]
class IpPool extends Model
{
    /** @use HasFactory<IpPoolFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public const TYPES = ['dynamic' => 'Dynamic (PPPoE pool)', 'static' => 'Static / public IPs'];

    protected function casts(): array
    {
        return ['static_ip_charge' => 'decimal:2'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('network');
    }

    /**
     * @return BelongsTo<Router, $this>
     */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function size(): int
    {
        $start = ip2long($this->range_start);
        $end = ip2long($this->range_end);

        return $start !== false && $end !== false && $end >= $start ? $end - $start + 1 : 0;
    }
}
