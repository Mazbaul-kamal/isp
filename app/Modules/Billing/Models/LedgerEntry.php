<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Subscriber account statement. Debit = billed, credit = paid. balance_after > 0 is advance.
 *
 * @property int $id
 * @property int $subscriber_id
 * @property string $type
 * @property string $amount
 * @property string $balance_after
 * @property string $description
 * @property string|null $source_type
 * @property int|null $source_id
 * @property int|null $user_id
 * @property Carbon|null $created_at
 */
#[Fillable(['subscriber_id', 'type', 'amount', 'balance_after', 'description', 'source_type', 'source_id', 'user_id'])]
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'subscriber_ledger';

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'balance_after' => 'decimal:2'];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
