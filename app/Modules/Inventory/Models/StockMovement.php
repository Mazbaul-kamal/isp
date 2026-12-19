<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line of the stock ledger. Rows are never edited; a mistake is corrected with another movement.
 *
 * in      supplier → store (reason purchase|opening|repaired)
 * out     store → gone (reason damaged|lost|sold|vendor_return|adjustment)
 * issue   store → technician (to_user_id) or straight to a subscriber
 * install technician (from_user_id) → subscriber
 * return  technician or subscriber → store (reason faulty when it came back broken)
 *
 * @property int $id
 * @property int $item_id
 * @property string $type
 * @property string|null $reason
 * @property int $qty
 * @property int|null $serial_id
 * @property int|null $from_user_id
 * @property int|null $to_user_id
 * @property int|null $subscriber_id
 * @property string|null $unit_cost
 * @property int $store_after
 * @property string|null $reference
 * @property string|null $note
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property-read InventoryItem $item
 * @property-read InventorySerial|null $serial
 * @property-read User|null $fromUser
 * @property-read User|null $toUser
 * @property-read Subscriber|null $subscriber
 * @property-read User|null $creator
 */
#[Fillable(['item_id', 'type', 'reason', 'qty', 'serial_id', 'from_user_id', 'to_user_id', 'subscriber_id', 'unit_cost', 'store_after', 'reference', 'note', 'created_by'])]
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    public const TYPE_ISSUE = 'issue';

    public const TYPE_INSTALL = 'install';

    public const TYPE_RETURN = 'return';

    public const TYPES = [
        self::TYPE_IN => 'Stock in',
        self::TYPE_OUT => 'Stock out',
        self::TYPE_ISSUE => 'Issued',
        self::TYPE_INSTALL => 'Installed',
        self::TYPE_RETURN => 'Returned',
    ];

    public const IN_REASONS = ['purchase' => 'Purchase', 'opening' => 'Opening stock', 'repaired' => 'Repaired'];

    public const OUT_REASONS = ['damaged' => 'Damaged', 'lost' => 'Lost', 'sold' => 'Sold', 'vendor_return' => 'Returned to vendor', 'adjustment' => 'Count adjustment'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'store_after' => 'integer', 'unit_cost' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<InventorySerial, $this>
     */
    public function serial(): BelongsTo
    {
        return $this->belongsTo(InventorySerial::class, 'serial_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /**
     * @return BelongsTo<Subscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    public function reasonLabel(): ?string
    {
        if ($this->reason === null) {
            return null;
        }

        return __(self::IN_REASONS[$this->reason] ?? self::OUT_REASONS[$this->reason] ?? ($this->reason === 'faulty' ? 'Faulty' : $this->reason));
    }
}
