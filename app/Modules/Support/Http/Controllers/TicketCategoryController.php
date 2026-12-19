<?php

namespace App\Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Support\DataTables\TicketCategoryDataTable;
use App\Modules\Support\Http\Requests\TicketCategoryRequest;
use App\Modules\Support\Models\TicketCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TicketCategoryController extends Controller
{
    public function index(Request $request, TicketCategoryDataTable $table): Response|View
    {
        Gate::authorize('tickets.categories');

        return $table->respond($request) ?? view('support.categories.index', ['table' => $table]);
    }

    public function create(): View
    {
        Gate::authorize('tickets.categories');

        return view('support.categories.form', ['category' => new TicketCategory(['sla_hours' => 24, 'is_active' => true])]);
    }

    public function store(TicketCategoryRequest $request): JsonResponse|RedirectResponse
    {
        $category = TicketCategory::query()->create([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        return $this->done($request, __(':name has been added.', ['name' => $category->name]), route('ticket-categories.index'));
    }

    public function edit(TicketCategory $ticketCategory): View
    {
        Gate::authorize('tickets.categories');

        return view('support.categories.form', ['category' => $ticketCategory]);
    }

    public function update(TicketCategoryRequest $request, TicketCategory $ticketCategory): JsonResponse|RedirectResponse
    {
        $ticketCategory->update([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        return $this->done($request, __('Changes saved.'), route('ticket-categories.index'));
    }

    public function destroy(TicketCategory $ticketCategory): RedirectResponse
    {
        Gate::authorize('tickets.categories');
        $ticketCategory->delete();
        activity('support')->performedOn($ticketCategory)->event('deleted')->log('Ticket category deleted');

        return redirect()->route('ticket-categories.index')->with('success', __(':name has been deleted.', ['name' => $ticketCategory->name]));
    }
}
