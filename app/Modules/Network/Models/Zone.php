<?php

namespace App\Modules\Network\Models;

use App\Modules\Core\Models\Upazila;
use Database\Factories\ZoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Area / zone / sub-zone (any depth). Subscribers, routers and network nodes belong to a zone.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string|null $name_bn
 * @property string|null $code
 * @property bool $is_active
 */
#[Fillable(['parent_id', 'name', 'name_bn', 'code', 'upazila_id', 'description', 'is_active'])]
#[UseFactory(ZoneFactory::class)]
class Zone extends Model
{
    /** @use HasFactory<ZoneFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges()->useLogName('network');
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'parent_id');
    }

    /**
     * @return HasMany<Zone, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Zone::class, 'parent_id');
    }

    /**
     * @return BelongsTo<Upazila, $this>
     */
    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    public function localName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }

    /**
     * Ids of this zone and every zone below it.
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        $all = self::query()->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [$this->id];
        $queue = [$this->id];

        while ($queue !== []) {
            $current = array_shift($queue);

            foreach ($all->get($current, collect()) as $child) {
                $ids[] = $child->id;
                $queue[] = $child->id;
            }
        }

        return $ids;
    }

    /**
     * Zones ordered as a tree with depth, for indented selects: id => "— — Name".
     *
     * @param  list<int>  $exclude
     * @return array<int, string>
     */
    public static function treeOptions(array $exclude = []): array
    {
        /** @var Collection<int, Zone> $zones */
        $zones = self::query()->orderBy('name')->get(['id', 'parent_id', 'name', 'name_bn']);
        $byParent = $zones->groupBy(fn (Zone $z) => $z->parent_id ?? 0);
        $options = [];

        $walk = function (int $parent, int $depth) use (&$walk, &$options, $byParent, $exclude): void {
            foreach ($byParent->get($parent, collect()) as $zone) {
                if (in_array($zone->id, $exclude, true)) {
                    continue;
                }

                $options[$zone->id] = str_repeat('— ', $depth).$zone->localName();
                $walk($zone->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $options;
    }
}
