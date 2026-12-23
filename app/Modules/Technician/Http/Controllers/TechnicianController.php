<?php

namespace App\Modules\Technician\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Modules\Subscribers\Services\ConnectionRequestService;
use App\Modules\Support\Http\Requests\ProgressRequest;
use App\Modules\Support\Models\Outage;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Modules\Support\Services\TicketService;
use App\Support\Pwa\FieldPwa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Technician PWA: assigned tickets with notes and photos, installation jobs and outage notices.
 * Technicians see only work given to them; people who assign tickets can open any ticket here.
 */
class TechnicianController extends Controller
{
    /** Statuses a technician can set from the field. */
    public const FIELD_STATUSES = [Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_ON_HOLD, Ticket::STATUS_RESOLVED];

    public function __construct(private TicketService $tickets) {}

    public function home(Request $request): View
    {
        $user = $this->user($request);
        $mine = Ticket::query()->where('assigned_to', $user->id)->active();

        return view('technician.home', [
            'openCount' => (clone $mine)->count(),
            'overdueCount' => (clone $mine)->where('sla_due_at', '<', now())->count(),
            'resolvedToday' => Ticket::query()->where('assigned_to', $user->id)->where('resolved_at', '>=', today())->count(),
            'next' => (clone $mine)->with(['subscriber:id,code,name,name_bn,phone,address', 'category:id,name,name_bn'])
                ->orderByRaw('sla_due_at is null')->orderBy('sla_due_at')->limit(5)->get(),
            'jobs' => $this->jobsQuery($user)->where('stage', 'survey')->count(),
            'outages' => $this->outagesQuery($user)->active()->with('zones:id,name,name_bn')->latest('starts_at')->get(),
        ]);
    }

    public function tickets(Request $request): View
    {
        $user = $this->user($request);
        $done = $request->query('show') === 'done';

        $tickets = Ticket::query()->where('assigned_to', $user->id)
            ->when($done, fn (Builder $q) => $q->whereNotIn('status', Ticket::ACTIVE_STATUSES)->latest('resolved_at')->limit(30),
                fn (Builder $q) => $q->active()->orderByRaw('sla_due_at is null')->orderBy('sla_due_at'))
            ->with(['subscriber:id,code,name,name_bn,phone,address', 'category:id,name,name_bn'])
            ->get();

        return view('technician.tickets', ['tickets' => $tickets, 'done' => $done]);
    }

    public function ticket(Request $request, Ticket $ticket): View
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->load(['subscriber.package', 'subscriber.zone', 'category', 'zone', 'updates.user:id,name', 'updates.assignee:id,name', 'updates.media']);

        return view('technician.ticket', [
            'ticket' => $ticket,
            'statuses' => collect(Ticket::STATUSES)->only(self::FIELD_STATUSES)->map(fn (string $s): string => __($s))->all(),
        ]);
    }

    public function progress(ProgressRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);
        $request->validate(['status' => ['nullable', Rule::in([...self::FIELD_STATUSES, $ticket->status])]]);

        try {
            $this->tickets->progress($ticket, $request->validated('status'), $request->validated('note'), $request->photos());
        } catch (InvalidArgumentException $e) {
            return back()->exceptInput(...self::PRIVATE_INPUT)->with('error', $e->getMessage());
        }

        return redirect()->route('technician.ticket', $ticket)->with('success', __('Ticket updated.'));
    }

    public function createTicket(Request $request): View
    {
        abort_unless($this->user($request)->can('tickets.create'), 403);

        return view('technician.ticket-create', [
            'categories' => TicketCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
                ->mapWithKeys(fn (TicketCategory $c): array => [$c->id => $c->localName()])->all(),
        ]);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($user->can('tickets.create'), 403);

        $data = $request->validate([
            'subscriber_id' => ['required', Rule::exists('subscribers', 'id')->whereNull('deleted_at')],
            'category_id' => ['required', Rule::exists('ticket_categories', 'id')->whereNull('deleted_at')],
            'subject' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], ['subscriber_id' => __('Subscriber'), 'category_id' => __('Category')]);

        $ticket = $this->tickets->create([...$data, 'channel' => 'field', 'priority' => 'normal', 'assigned_to' => $user->id], $user);

        return redirect()->route('technician.ticket', $ticket)->with('success', __('Ticket :number opened.', ['number' => $ticket->number]));
    }

    public function jobs(Request $request): View
    {
        $user = $this->user($request);

        return view('technician.jobs', [
            'pending' => $this->jobsQuery($user)->where('stage', 'survey')->with(['zone:id,name,name_bn', 'package:id,name,name_bn'])->orderBy('scheduled_at')->get(),
            'done' => $this->jobsQuery($user)->whereIn('stage', ['installation', 'charge', 'done'])->with(['zone:id,name,name_bn'])->latest('updated_at')->limit(10)->get(),
        ]);
    }

    public function job(Request $request, ConnectionRequest $connection): View
    {
        $this->authorizeJob($request, $connection);
        $connection->load(['zone', 'package']);

        return view('technician.job', ['job' => $connection]);
    }

    public function install(Request $request, ConnectionRequest $connection, ConnectionRequestService $connections): RedirectResponse
    {
        $this->authorizeJob($request, $connection);
        abort_unless($this->user($request)->can('connections.manage'), 403);
        $data = $request->validate(['installation_note' => ['nullable', 'string', 'max:1000']]);

        try {
            $connections->step($connection, 'install', $data);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('technician.jobs')->with('success', __('Installation recorded. The office will collect the connection charge and activate the line.'));
    }

    public function outages(Request $request): View
    {
        $query = $this->outagesQuery($this->user($request))->with('zones:id,name,name_bn');

        return view('technician.outages', [
            'active' => (clone $query)->active()->latest('starts_at')->get(),
            'recent' => (clone $query)->whereNotNull('resolved_at')->latest('resolved_at')->limit(10)->get(),
        ]);
    }

    public function manifest(): Response
    {
        return FieldPwa::manifest(__('Technician'), 'technician.home', '/technician/');
    }

    public function serviceWorker(): Response
    {
        return FieldPwa::serviceWorker('technician', 'technician.offline', '/technician/');
    }

    public function offline(): View
    {
        return view('technician.offline');
    }

    /**
     * @return Builder<ConnectionRequest>
     */
    private function jobsQuery(User $user): Builder
    {
        return ConnectionRequest::query()->where('technician_id', $user->id);
    }

    /**
     * Outages in the technician's work areas (all outages when no areas are set).
     *
     * @return Builder<Outage>
     */
    private function outagesQuery(User $user): Builder
    {
        $zoneIds = $user->workZoneIds();

        return Outage::query()->when($zoneIds !== null, fn (Builder $q) => $q->whereHas('zones', fn (Builder $z) => $z->whereIn('zones.id', $zoneIds)));
    }

    private function authorizeTicket(Request $request, Ticket $ticket): void
    {
        $user = $this->user($request);
        abort_unless($ticket->assigned_to === $user->id || $user->can('tickets.assign'), 404);
    }

    private function authorizeJob(Request $request, ConnectionRequest $connection): void
    {
        abort_unless($connection->technician_id === $this->user($request)->id, 404);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
