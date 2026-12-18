<?php

namespace App\Modules\Subscribers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\DataTables\ConnectionRequestDataTable;
use App\Modules\Subscribers\Http\Requests\ConnectionRequestRequest;
use App\Modules\Subscribers\Http\Requests\ConnectionStepRequest;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Modules\Subscribers\Services\ConnectionRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class ConnectionRequestController extends Controller
{
    public function __construct(private ConnectionRequestService $connections) {}

    public function index(Request $request, ConnectionRequestDataTable $table): Response|View
    {
        Gate::authorize('connections.view');

        if ($response = $table->respond($request)) {
            return $response;
        }

        $counts = ConnectionRequest::query()->toBase()->selectRaw('stage, count(*) as total')->groupBy('stage')->pluck('total', 'stage');

        return view('subscribers.connections.index', ['table' => $table, 'counts' => $counts]);
    }

    public function create(): View
    {
        Gate::authorize('connections.manage');

        return view('subscribers.connections.form', [
            'connection' => new ConnectionRequest(['source' => 'office', 'zone_id' => session('zone_id'), 'connection_charge' => setting('subscribers.connection_charge', 0)]),
            ...$this->formData(),
        ]);
    }

    public function store(ConnectionRequestRequest $request): RedirectResponse
    {
        $connection = $this->connections->create($request->validated());

        return redirect()->route('connections.show', $connection)->with('success', __('Connection request :number saved.', ['number' => $connection->number]));
    }

    public function show(ConnectionRequest $connection): View
    {
        Gate::authorize('connections.view');

        return view('subscribers.connections.show', [
            'connection' => $connection->load('zone', 'package', 'technician', 'subscriber'),
            'technicians' => User::query()->active()->role(['Technician', 'Manager', 'ISP Owner'])->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function edit(ConnectionRequest $connection): View
    {
        Gate::authorize('connections.manage');
        abort_unless($connection->isOpen(), 404);

        return view('subscribers.connections.form', ['connection' => $connection, ...$this->formData()]);
    }

    public function update(ConnectionRequestRequest $request, ConnectionRequest $connection): RedirectResponse
    {
        abort_unless($connection->isOpen(), 404);
        $connection->update($request->validated());

        return redirect()->route('connections.show', $connection)->with('success', __('Changes saved.'));
    }

    public function step(ConnectionStepRequest $request, ConnectionRequest $connection, string $step): JsonResponse|RedirectResponse
    {
        try {
            $this->connections->step($connection, $step, $request->validated());
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __('Connection request updated.'), route('connections.show', $connection));
    }

    public function destroy(ConnectionRequest $connection): RedirectResponse
    {
        Gate::authorize('connections.manage');
        abort_if($connection->stage === 'done', 403);
        $connection->delete();

        return redirect()->route('connections.index')->with('success', __(':name has been deleted.', ['name' => $connection->number]));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'zones' => Zone::treeOptions(),
            'packages' => Package::query()->active()->orderBy('price')->get()->mapWithKeys(fn (Package $p) => [$p->id => $p->localName().' · '.$p->speedLabel()])->all(),
        ];
    }
}
