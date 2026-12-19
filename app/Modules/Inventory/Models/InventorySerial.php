<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One serial-tracked unit (ONU, router) and where it is now.
 *
 * @property int $id
 * @property int $item_id
 * @property string $serial
 * @property string|null $mac
 * @property string $status
 * @property int|null $holder_id
 * @property int|null $subscriber_id
 * @property string|null $unit_cost
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read User|null $holder
 * @property-read Subscriber|null $subscriber
 */
#[Fillable(['item_id', 'serial', 'mac', 'status', 'holder_id', 'subscriber_id', 'unit_cost'])]
class InventorySerial extends Model
{
    public const STATUS_IN_STOCK = 'in_stock';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_INSTALLED = 'installed';

    public const STATUS_FAULTY = 'faulty';

    public const STATUS_WRITTEN_OFF = 'written_off';

    public const STATUSES = [
        self::STATUS_IN_STOCK => 'In stock',
        self::STATUS_ISSUED => 'With technician',
        self::STATUS_INSTALLED => 'Installed',
        self::STATUS_FAULTY => 'Faulty',
        self::STATUS_WRITTEN_OFF => 'Written off',
    ];

    protected function casts(): array
    {
        return ['unit_cost' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'holder_id');
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'serial_id');
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    /**
     * "SN123 · AA:BB:…" for pickers and lists.
     */
    public function label(): string
    {
        return $this->serial.($this->mac ? ' · '.$this->mac : '');
    }
}
