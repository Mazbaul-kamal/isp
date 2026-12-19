<?php

namespace App\Modules\Support\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Kind of complaint (no internet, slow speed, fiber cut…) with its resolution target in hours.
 *
 * @property int $id
 * @property string $name
 * @property string|null $name_bn
 * @property int $sla_hours
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['name', 'name_bn', 'sla_hours', 'is_active', 'sort_order'])]
class TicketCategory extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['sla_hours' => 'integer', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'category_id');
    }

    public function localName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }
}
