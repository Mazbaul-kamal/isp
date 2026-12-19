<?php

namespace App\Modules\Inventory\Models;

use Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A stock item: ONU, router, fiber cable (metres), splitter, connector…
 * stock_qty is the usable quantity in the store; faulty serials are not counted.
 *
 * @property int $id
 * @property string $name
 * @property string|null $name_bn
 * @property string|null $sku
 * @property string $category
 * @property string $unit
 * @property bool $track_serial
 * @property string $unit_cost
 * @property int $low_stock_level
 * @property int $stock_qty
 * @property bool $is_active
 * @property string|null $note
 */
#[Fillable(['name', 'name_bn', 'sku', 'category', 'unit', 'track_serial', 'unit_cost', 'low_stock_level', 'is_active', 'note'])]
#[UseFactory(InventoryItemFactory::class)]
class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public const CATEGORIES = [
        'onu' => 'ONU',
        'router' => 'Router',
        'cable' => 'Fiber cable',
        'splitter' => 'Splitter',
        'connector' => 'Connector',
        'other' => 'Other',
    ];

    public const UNITS = ['pcs' => 'Pieces', 'meter' => 'Metres'];

    protected function casts(): array
    {
        return [
            'track_serial' => 'boolean',
            'unit_cost' => 'decimal:2',
            'low_stock_level' => 'integer',
            'stock_qty' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'sku', 'category', 'unit', 'track_serial', 'unit_cost', 'low_stock_level', 'is_active'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('inventory');
    }

    /**
     * @return HasMany<InventorySerial, $this>
     */
    public function serials(): HasMany
    {
        return $this->hasMany(InventorySerial::class, 'item_id');
    }

    /**
     * @return HasMany<InventoryHolding, $this>
     */
    public function holdings(): HasMany
    {
        return $this->hasMany(InventoryHolding::class, 'item_id');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'item_id');
    }

    public function localName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }

    public function categoryLabel(): string
    {
        return __(self::CATEGORIES[$this->category] ?? $this->category);
    }

    public function unitLabel(): string
    {
        return $this->unit === 'meter' ? __('m') : __('pcs');
    }

    public function isLowStock(): bool
    {
        return $this->low_stock_level > 0 && $this->stock_qty <= $this->low_stock_level;
    }

    public function stockValue(): float
    {
        return $this->stock_qty * (float) $this->unit_cost;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('low_stock_level', '>', 0)->whereColumn('stock_qty', '<=', 'low_stock_level');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
