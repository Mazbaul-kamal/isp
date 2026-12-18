<?php

namespace App\Modules\Network\Models;

use App\Support\Format;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Internet package sold to subscribers. router_profile is the PPP/hotspot profile on the router.
 *
 * @property int $id
 * @property string $name
 * @property string|null $name_bn
 * @property string $connection_type
 * @property string $download_mbps
 * @property string $upload_mbps
 * @property string $price
 * @property int $validity_days
 * @property string|null $router_profile
 * @property bool $is_active
 * @property bool $show_in_portal
 */
#[Fillable(['name', 'name_bn', 'connection_type', 'download_mbps', 'upload_mbps', 'price', 'validity_days', 'router_profile', 'description', 'is_active', 'show_in_portal', 'sort_order'])]
#[UseFactory(PackageFactory::class)]
class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public const TYPES = ['pppoe' => 'PPPoE', 'hotspot' => 'Hotspot', 'static' => 'Static IP'];

    protected function casts(): array
    {
        return [
            'download_mbps' => 'decimal:2',
            'upload_mbps' => 'decimal:2',
            'price' => 'decimal:2',
            'validity_days' => 'integer',
            'is_active' => 'boolean',
            'show_in_portal' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('network');
    }

    public function localName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }

    /**
     * "20 Mbps" (or "20/10 Mbps" when upload differs).
     */
    public function speedLabel(): string
    {
        $down = (float) $this->download_mbps;
        $up = (float) $this->upload_mbps;
        $fmt = fn (float $v): string => Format::number($v, fmod($v, 1.0) === 0.0 ? 0 : 1);

        return ($down === $up ? $fmt($down) : $fmt($down).'/'.$fmt($up)).' Mbps';
    }

    /**
     * MikroTik rate limit string, e.g. "10M/20M" (upload/download).
     */
    public function rateLimit(): string
    {
        $m = fn (string $v): string => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.').'M';

        return $m($this->upload_mbps).'/'.$m($this->download_mbps);
    }

    /**
     * @param  Builder<Package>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
