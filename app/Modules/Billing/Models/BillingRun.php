<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $run_date
 * @property int $invoices_created
 * @property string $amount
 * @property int $disconnected
 * @property int $reminders_sent
 * @property string $trigger
 * @property int|null $user_id
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
#[Fillable(['run_date', 'invoices_created', 'amount', 'disconnected', 'reminders_sent', 'trigger', 'user_id'])]
class BillingRun extends Model
{
    protected function casts(): array
    {
        return ['run_date' => 'date', 'amount' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
