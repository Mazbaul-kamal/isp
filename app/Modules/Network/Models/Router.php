<?php

namespace App\Modules\Network\Models;

use Database\Factories\RouterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A NAS: MikroTik router (RouterOS API) or a NAS that authenticates through FreeRADIUS.
 *
 * @property int $id
 * @property string $name
 * @property string $driver
 * @property string $host
 * @property int $api_port
 * @property bool $api_ssl
 * @property string|null $username
 * @property string|null $password
 * @property string|null $expired_profile
 * @property string $status
 * @property Carbon|null $last_seen_at
 * @property string|null $identity
 * @property string|null $version
 * @property string|null $last_error
 * @property bool $is_active
 */
#[Fillable(['name', 'driver', 'host', 'api_port', 'api_ssl', 'username', 'password', 'radius_secret', 'expired_profile', 'zone_id', 'notes', 'is_active'])]
#[Hidden(['password', 'radius_secret'])]
#[UseFactory(RouterFactory::class)]
class Router extends Model
{
    /** @use HasFactory<RouterFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public const DRIVERS = ['mikrotik' => 'MikroTik (RouterOS API)', 'radius' => 'FreeRADIUS'];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'radius_secret' => 'encrypted',
            'api_ssl' => 'boolean',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
            'api_port' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'driver', 'host', 'api_port', 'api_ssl', 'username', 'expired_profile', 'zone_id', 'is_active'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('network');
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * @return HasMany<IpPool, $this>
     */
    public function ipPools(): HasMany
    {
        return $this->hasMany(IpPool::class);
    }
}
