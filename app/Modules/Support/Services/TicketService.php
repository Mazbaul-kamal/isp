<?php

namespace App\Modules\Support\Services;

use App\Models\User;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Modules\Support\Models\TicketUpdate;
use App\Modules\Support\Notifications\CustomerReplied;
use App\Modules\Support\Notifications\TicketAssigned;
use App\Modules\Support\Notifications\TicketOverdue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;

/**
 * Ticket lifecycle: open → assigned → in progress / on hold → resolved → closed (and reopen).
 *
 * The SLA deadline is the category's hours times the priority factor, counted from creation.
 * Every change is written to ticket_updates, so the history doubles as the audit trail.
 */
class TicketService
{
    public function __construct(private SupportNotifier $notifier, private ModuleRegistry $modules) {}

    /**
     * @param  array<string, mixed>  $data  Ticket fields plus optional assigned_to
     */
    public function create(array $data, ?User $by = null): Ticket
    {
        $by ??= auth()->user() instanceof User ? auth()->user() : null;

        $ticket = DB::transaction(function () use ($data, $by): Ticket {
            $subscriber = ! empty($data['subscriber_id']) ? Subscriber::query()->find($data['subscriber_id']) : null;

            $ticket = new Ticket($data);
            $ticket->zone_id = $data['zone_id'] ?? $subscriber?->zone_id;
            $ticket->forceFill(['status' => Ticket::STATUS_OPEN, 'created_by' => $by?->id]);
            $ticket->save();
            $ticket->forceFill([
                'number' => 'TK'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT),
                'sla_due_at' => $this->slaDue($ticket, $ticket->created_at ?? now()),
            ])->saveQuietly();

            $this->log($ticket, $by, 'created', $ticket->description, null, Ticket::STATUS_OPEN);

            return $ticket;
        });

        $ticket->loadMissing('subscriber');
        $this->notifier->ticket('created', $ticket);

        if (! empty($data['assigned_to']) && ($assignee = User::query()->find($data['assigned_to']))) {
            $this->assign($ticket, $assignee, null, $by);
        }

        return $ticket->refresh();
    }

    /**
     * Change subject, category or priority. A new category or priority moves the SLA deadline.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Ticket $ticket, array $data): Ticket
    {
        $ticket->fill($data);

        if ($ticket->isDirty(['category_id', 'priority']) && $ticket->created_at) {
            $ticket->sla_due_at = $this->slaDue($ticket, $ticket->created_at);
            $ticket->sla_breached_at = null;
        }

        $ticket->save();

        return $ticket;
    }

    /**
     * Give the ticket to a technician or agent (null takes it back to the queue).
     */
    public function assign(Ticket $ticket, ?User $assignee, ?string $note = null, ?User $by = null): void
    {
        $by ??= auth()->user() instanceof User ? auth()->user() : null;

        if (! $ticket->isActive()) {
            throw new InvalidArgumentException(__('Reopen the ticket before assigning it.'));
        }

        DB::transaction(function () use ($ticket, $assignee, $note, $by): void {
            $from = $ticket->status;
            $to = $assignee
                ? ($from === Ticket::STATUS_OPEN ? Ticket::STATUS_ASSIGNED : $from)
                : Ticket::STATUS_OPEN;

            $ticket->forceFill(['assigned_to' => $assignee?->id, 'status' => $to])->save();
            $this->log($ticket, $by, 'assign', $note, $from, $to, $assignee?->id);
        });

        if ($assignee) {
            if ($assignee->id !== $by?->id) {
                $assignee->notify(new TicketAssigned($ticket, $this->urlFor($assignee, $ticket)));
            }

            $ticket->loadMissing('subscriber');
            $this->notifier->ticket('assigned', $ticket, $assignee);
        }
    }

    /**
     * A note and/or a status change, with optional photos from the field.
     *
     * @param  list<UploadedFile>  $photos
     */
    public function progress(Ticket $ticket, ?string $status, ?string $note, array $photos = [], ?User $by = null): TicketUpdate
    {
        $by ??= auth()->user() instanceof User ? auth()->user() : null;
        $status = $status ?: $ticket->status;

        if (! array_key_exists($status, Ticket::STATUSES)) {
            throw new InvalidArgumentException(__('Unknown status.'));
        }

        if ($status === $ticket->status && blank($note) && $photos === []) {
            throw new InvalidArgumentException(__('Write a note, add a photo or change the status.'));
        }

        if ($ticket->status === Ticket::STATUS_CLOSED && $status === Ticket::STATUS_CLOSED) {
            throw new InvalidArgumentException(__('This ticket is closed. Reopen it to add updates.'));
        }

        $update = DB::transaction(function () use ($ticket, $status, $note, $photos, $by): TicketUpdate {
            $from = $ticket->status;
            $changes = ['status' => $status];

            if ($ticket->first_response_at === null && $by && $by->id !== $ticket->created_by) {
                $changes['first_response_at'] = now();
            }

            if ($status === Ticket::STATUS_RESOLVED && $from !== Ticket::STATUS_RESOLVED) {
                $changes['resolved_at'] = now();
            }

            if ($status === Ticket::STATUS_CLOSED) {
                $changes['closed_at'] = now();
                $changes['resolved_at'] = $ticket->resolved_at ?? now();
            }

            if (in_array($status, Ticket::ACTIVE_STATUSES, true) && ! in_array($from, Ticket::ACTIVE_STATUSES, true)) {
                $changes['resolved_at'] = null;
                $changes['closed_at'] = null;
            }

            $ticket->forceFill($changes)->save();

            $update = $this->log($ticket, $by, $from === $status ? 'note' : 'status', $note, $from === $status ? null : $from, $from === $status ? null : $status);

            foreach ($photos as $photo) {
                $update->addMedia($photo)->toMediaCollection('photos');
            }

            return $update;
        });

        if ($update->status_to === Ticket::STATUS_RESOLVED) {
            $ticket->loadMissing('subscriber');

            if ($this->notifier->ticket('resolved', $ticket)) {
                $update->forceFill(['sms_sent' => true])->save();
            }
        }

        return $update;
    }

    public function delete(Ticket $ticket): void
    {
        $ticket->delete();
    }

    /**
     * Mark tickets that passed their SLA and tell the assignee (or the people who assign tickets).
     */
    public function flagOverdue(): int
    {
        $count = 0;

        Ticket::query()->overdue()->whereNull('sla_breached_at')->with(['assignee', 'subscriber'])
            ->chunkById(100, function ($tickets) use (&$count): void {
                foreach ($tickets as $ticket) {
                    $ticket->forceFill(['sla_breached_at' => now()])->saveQuietly();
                    $recipients = $ticket->assignee ? collect([$ticket->assignee]) : $this->dispatchers();

                    foreach ($recipients as $user) {
                        $user->notify(new TicketOverdue($ticket, $this->urlFor($user, $ticket)));
                    }

                    $count++;
                }
            });

        return $count;
    }

    public function slaDue(Ticket $ticket, Carbon $from): Carbon
    {
        $hours = $ticket->category_id ? (int) (TicketCategory::query()->withTrashed()->whereKey($ticket->category_id)->value('sla_hours') ?? 24) : 24;
        $factor = Ticket::PRIORITY_SLA_FACTOR[$ticket->priority] ?? 1.0;

        return $from->copy()->addMinutes((int) round($hours * 60 * $factor));
    }

    /**
     * Where a user should open the ticket: the technician app for field staff, the office page otherwise.
     */
    public function urlFor(User $user, Ticket $ticket): string
    {
        if ($this->modules->isEnabled('technician') && ! $user->can('dashboard.view')) {
            return route('technician.ticket', $ticket);
        }

        return route('tickets.show', $ticket);
    }

    /**
     * Staff who can work on tickets, for the "assign to" list.
     *
     * @return array<int, string>
     */
    public function assignableOptions(): array
    {
        if (Permission::query()->where('name', 'tickets.update')->doesntExist()) {
            return [];
        }

        return User::permission('tickets.update')->where('status', User::STATUS_ACTIVE)->whereNull('reseller_id')
            ->with('roles')->orderBy('name')->get()
            ->mapWithKeys(fn (User $u): array => [$u->id => $u->name.(($role = $u->getRoleNames()->first()) ? ' · '.__($role) : '')])
            ->all();
    }

    /**
     * @return Collection<int, User>
     */
    private function dispatchers(): Collection
    {
        if (Permission::query()->where('name', 'tickets.assign')->doesntExist()) {
            return collect();
        }

        return User::permission('tickets.assign')->where('status', User::STATUS_ACTIVE)->whereNull('reseller_id')->get();
    }

    /**
     * A message from the customer (self-care portal). The assignee gets a bell notification.
     */
    public function customerReply(Ticket $ticket, string $note): TicketUpdate
    {
        $update = $this->log($ticket, null, 'customer', $note, null, null);
        $ticket->loadMissing('assignee');

        if ($ticket->assignee) {
            $ticket->assignee->notify(new CustomerReplied($ticket, $this->urlFor($ticket->assignee, $ticket)));
        }

        return $update;
    }

    private function log(Ticket $ticket, ?User $by, string $type, ?string $note, ?string $from, ?string $to, ?int $assignee = null): TicketUpdate
    {
        return $ticket->updates()->create([
            'user_id' => $by?->id,
            'type' => $type,
            'note' => $note,
            'status_from' => $from,
            'status_to' => $to,
            'assigned_to' => $assignee,
        ]);
    }
}
