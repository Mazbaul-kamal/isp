<?php

namespace App\Modules\Subscribers\Models;

use App\Models\User;
use App\Modules\Network\Models\Router;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One router change for a subscriber (create/update with enable or disable, remove, disconnect).
 *
 * @property int $id
 * @property int|null $router_id
 * @property int|null $subscriber_id
 * @property string $action
 * @property array<string, mixed>|null $payload
 * @property string $status
 * @property int $attempts
 * @property string|null $error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Router|null $router
 * @property-read Subscriber|null $subscriber
 */
#[Fillable(['router_id', 'subscriber_id', 'action', 'payload', 'status', 'attempts', 'error', 'user_id'])]
class NetworkSyncLog extends Model
{
    public const ACTIONS = [
        'upsert' => 'Update account',
        'remove' => 'Remove account',
        'disconnect' => 'Disconnect session',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'attempts' => 'integer'];
    }

    /**
     * @return BelongsTo<Router, $this>
     */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class)->withTrashed();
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
