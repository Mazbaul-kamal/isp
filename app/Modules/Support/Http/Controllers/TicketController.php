<?php

namespace App\Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\DataTables\TicketDataTable;
use App\Modules\Support\Http\Requests\AssignRequest;
use App\Modules\Support\Http\Requests\ProgressRequest;
use App\Modules\Support\Http\Requests\TicketRequest;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Modules\Support\Models\TicketUpdate;
use App\Modules\Support\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class TicketController extends Controller
{
    public function __construct(private TicketService $tickets) {}

    public function index(Request $request, TicketDataTable $table): Response|View
    {
        Gate::authorize('tickets.view');

        return $table->respond($request) ?? view('support.tickets.index', ['table' => $table, 'stats' => TicketDataTable::stats()]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('tickets.create');
        $subscriber = $request->integer('subscriber') ? Subscriber::query()->find($request->integer('subscriber')) : null;

        return view('support.tickets.create', [
            'ticket' => new Ticket(['subscriber_id' => $subscriber?->id, 'channel' => 'phone', 'priority' => 'normal']),
            'subscriber' => $subscriber,
            'categories' => $this->categoryOptions(),
            'zones' => Zone::treeOptions(),
            'staff' => $request->user()?->can('tickets.assign') ? $this->tickets->assignableOptions() : [],
        ]);
    }

    public function store(TicketRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->create($request->validated());

        return redirect()->route('tickets.show', $ticket)->with('success', __('Ticket :number opened.', ['number' => $ticket->number]));
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('tickets.view');
        $ticket->load(['subscriber.package', 'subscriber.zone', 'category', 'assignee', 'creator:id,name', 'zone', 'updates.user:id,name', 'updates.assignee:id,name', 'updates.media']);

        return view('support.tickets.show', [
            'ticket' => $ticket,
            'others' => $ticket->subscriber_id
                ? Ticket::query()->where('subscriber_id', $ticket->subscriber_id)->whereKeyNot($ticket->id)->latest('id')->limit(5)->get()
                : collect(),
        ]);
    }

    public function edit(Ticket $ticket): View
    {
        Gate::authorize('tickets.update');

        return view('support.tickets.edit', ['ticket' => $ticket, 'categories' => $this->categoryOptions($ticket->category_id)]);
    }

    public function update(TicketRequest $request, Ticket $ticket): JsonResponse|RedirectResponse
    {
        $this->tickets->update($ticket, $request->validated());

        return $this->done($request, __('Changes saved.'), route('tickets.show', $ticket));
    }

    public function assignForm(Ticket $ticket): View
    {
        Gate::authorize('tickets.assign');

        return view('support.tickets.assign', ['ticket' => $ticket, 'staff' => $this->tickets->assignableOptions()]);
    }

    public function assign(AssignRequest $request, Ticket $ticket): JsonResponse|RedirectResponse
    {
        $assignee = $request->filled('assigned_to') ? User::query()->find($request->integer('assigned_to')) : null;

        try {
            $this->tickets->assign($ticket, $assignee, $request->validated('note'));
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, $assignee ? __('Assigned to :name.', ['name' => $assignee->name]) : __('Ticket moved back to the queue.'), route('tickets.show', $ticket));
    }

    public function progress(ProgressRequest $request, Ticket $ticket): RedirectResponse
    {
        try {
            $this->tickets->progress($ticket, $request->validated('status'), $request->validated('note'), $request->photos());
        } catch (InvalidArgumentException $e) {
            return back()->exceptInput(...self::PRIVATE_INPUT)->with('error', $e->getMessage());
        }

        return redirect()->route('tickets.show', $ticket)->with('success', __('Ticket updated.'));
    }

    public function destroy(Ticket $ticket): RedirectResponse
    {
        Gate::authorize('tickets.delete');
        $this->tickets->delete($ticket);

        return redirect()->route('tickets.index')->with('success', __('Ticket :number deleted.', ['number' => $ticket->number]));
    }

    /**
     * Field photo of a ticket update (private disk).
     */
    public function media(Ticket $ticket, Media $media): BinaryFileResponse
    {
        Gate::authorize('tickets.view');
        abort_unless(
            $media->model_type === (new TicketUpdate)->getMorphClass()
                && TicketUpdate::query()->whereKey($media->model_id)->where('ticket_id', $ticket->id)->exists(),
            404,
        );

        return response()->file($media->getPath(), [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes($media->file_name).'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function categoryOptions(?int $include = null): array
    {
        return TicketCategory::query()->where(fn ($q) => $q->where('is_active', true)->when($include, fn ($q) => $q->orWhere('id', $include)))
            ->orderBy('sort_order')->orderBy('name')->get()
            ->mapWithKeys(fn (TicketCategory $c): array => [$c->id => $c->localName().' · '.__(':hours h SLA', ['hours' => $c->sla_hours])])->all();
    }
}
