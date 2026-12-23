<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Modules\Support\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Customer complaints from the portal (channel "portal"). Staff-only notes are not shown here.
 */
class PortalTicketController extends PortalBaseController
{
    /** Open tickets a customer may have at once. */
    public const MAX_OPEN = 3;

    /** Timeline entries a customer can see. */
    public const PUBLIC_TYPES = ['created', 'assign', 'status', 'customer'];

    public function __construct(private TicketService $tickets) {}

    public function index(): View
    {
        return view('portal.tickets.index', [
            'tickets' => $this->subscriber()->tickets()->with('category:id,name,name_bn')->latest('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('portal.tickets.create', [
            'categories' => TicketCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
                ->mapWithKeys(fn (TicketCategory $c): array => [$c->id => $c->localName()])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $subscriber = $this->subscriber();
        $data = $request->validate([
            'category_id' => ['required', Rule::exists('ticket_categories', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'subject' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], ['category_id' => __('Problem'), 'subject' => __('Subject'), 'description' => __('Details')]);

        if ($subscriber->tickets()->whereIn('status', Ticket::ACTIVE_STATUSES)->count() >= self::MAX_OPEN) {
            return back()->exceptInput(...self::PRIVATE_INPUT)->with('error', __('You already have :count open complaints. We will contact you soon.', ['count' => self::MAX_OPEN]));
        }

        $ticket = $this->tickets->create([...$data, 'subscriber_id' => $subscriber->id, 'channel' => 'portal', 'priority' => 'normal']);

        return redirect()->route('portal.tickets.show', $ticket)->with('success', __('Complaint :number received.', ['number' => $ticket->number]));
    }

    public function show(Ticket $ticket): View
    {
        $this->authorizeTicket($ticket);
        $ticket->load(['category', 'assignee:id,name,phone', 'updates' => fn ($q) => $q->whereIn('type', self::PUBLIC_TYPES)->with('assignee:id,name')]);

        return view('portal.tickets.show', ['ticket' => $ticket]);
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']], [], ['note' => __('Message')]);

        if (! $ticket->isActive()) {
            return back()->with('error', __('This complaint is closed. Please open a new one.'));
        }

        $this->tickets->customerReply($ticket, $data['note']);

        return back()->with('success', __('Message sent.'));
    }

    private function authorizeTicket(Ticket $ticket): void
    {
        abort_unless($ticket->subscriber_id === $this->subscriber()->id, 404);
    }
}
