<?php

namespace App\Modules\Support\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * One entry in a ticket's history: a note, a status change or an assignment, with optional field photos.
 *
 * @property int $id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property string $type
 * @property string|null $note
 * @property string|null $status_from
 * @property string|null $status_to
 * @property int|null $assigned_to
 * @property bool $sms_sent
 * @property Carbon|null $created_at
 * @property-read User|null $user
 * @property-read User|null $assignee
 */
#[Fillable(['ticket_id', 'user_id', 'type', 'note', 'status_from', 'status_to', 'assigned_to', 'sms_sent'])]
class TicketUpdate extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['sms_sent' => 'boolean'];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos')->useDisk('local')->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
