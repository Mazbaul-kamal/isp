<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Quantity of an item a technician has taken from the store and not yet installed or returned.
 *
 * @property int $id
 * @property int $item_id
 * @property int $user_id
 * @property int $qty
 * @property-read InventoryItem $item
 * @property-read User $user
 */
#[Fillable(['item_id', 'user_id', 'qty'])]
class InventoryHolding extends Model
{
    protected function casts(): array
    {
        return ['qty' => 'integer'];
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
