<?php

namespace App\Modules\Subscribers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Upazila;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySerial;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Network\Models\NetworkNode;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Subscribers\DataTables\SubscriberDataTable;
use App\Modules\Subscribers\Http\Requests\SubscriberRequest;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberNetworkService;
use App\Modules\Subscribers\Services\SubscriberService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class SubscriberController extends Controller
{
    public function __construct(private SubscriberService $subscribers, private SubscriberNetworkService $network) {}

    public function index(Request $request, SubscriberDataTable $table): Response|View
    {
        Gate::authorize('subscribers.view');

        if ($response = $table->respond($request)) {
            return $response;
        }

        $counts = Subscriber::query()->inSelectedZone()->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('subscribers.index', ['table' => $table, 'counts' => $counts]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('subscribers.create');

        $connection = $request->integer('connection_request')
            ? ConnectionRequest::query()->whereKey($request->integer('connection_request'))->where('stage', 'charge')->firstOrFail()
            : null;

        $subscriber = new Subscriber([
            'name' => $connection?->name,
            'phone' => $connection?->phone,
            'address' => $connection?->address,
            'zone_id' => $connection->zone_id ?? session('zone_id'),
            'package_id' => $connection?->package_id,
            'connection_date' => now(),
            'pppoe_password' => $this->subscribers->suggestPassword(),
        ]);

        return view('subscribers.form', ['subscriber' => $subscriber, 'connection' => $connection, ...$this->formData()]);
    }

    public function store(SubscriberRequest $request): RedirectResponse
    {
        $connection = $request->integer('connection_request_id')
            ? ConnectionRequest::query()->whereKey($request->integer('connection_request_id'))->where('stage', 'charge')->first()
            : null;

        $subscriber = $this->subscribers->create($request->subscriberData(), $request->uploads(), $connection);

        return redirect()->route('subscribers.show', $subscriber)->with('success', __('Subscriber :code added.', ['code' => $subscriber->code]));
    }

    public function show(Subscriber $subscriber): View
    {
        Gate::authorize('subscribers.view');

        $subscriber->load([
            'zone', 'package', 'router', 'networkNode', 'upazila.district', 'creator:id,name', 'reseller',
            'statusLogs.user:id,name', 'packageChanges.fromPackage', 'packageChanges.toPackage', 'packageChanges.user:id,name',
            'shifts.user:id,name', 'shifts.fromZone', 'shifts.toZone', 'media',
        ]);

        return view('subscribers.show', [
            'subscriber' => $subscriber,
            'syncLogs' => $subscriber->syncLogs()->with('router:id,name')->limit(15)->get(),
            'transitions' => SubscriberService::TRANSITIONS[$subscriber->status] ?? [],
            'connection' => ConnectionRequest::query()->where('subscriber_id', $subscriber->id)->first(),
            'invoices' => $subscriber->invoices()->latest('period_from')->latest('id')->limit(12)->get(),
            'payments' => $subscriber->payments()->with('collector:id,name')->latest('id')->limit(12)->get(),
            'ledger' => $subscriber->ledger()->latest('id')->limit(30)->get(),
            'charges' => $subscriber->charges()->whereNull('invoice_id')->latest('id')->get(),
            'outstanding' => (float) $subscriber->invoices()->open()->sum('due'),
            'tickets' => app(ModuleRegistry::class)->isEnabled('support')
                ? $subscriber->tickets()->with(['category:id,name,name_bn', 'assignee:id,name'])->latest('id')->limit(15)->get()
                : collect(),
            ...$this->equipment($subscriber),
        ]);
    }

    /**
     * Serial devices fitted at this subscriber and net quantities of other material (cable, connectors).
     *
     * @return array{showEquipment: bool, equipment: Collection<int, InventorySerial>, materials: \Illuminate\Support\Collection<int, array{item: InventoryItem, qty: int}>}
     */
    private function equipment(Subscriber $subscriber): array
    {
        if (! app(ModuleRegistry::class)->isEnabled('inventory')) {
            return ['showEquipment' => false, 'equipment' => new Collection, 'materials' => collect()];
        }

        $signed = "SUM(CASE WHEN type = 'return' THEN -qty ELSE qty END)";
        $totals = StockMovement::query()->where('subscriber_id', $subscriber->id)->whereNull('serial_id')
            ->whereIn('type', [StockMovement::TYPE_ISSUE, StockMovement::TYPE_INSTALL, StockMovement::TYPE_RETURN])
            ->groupBy('item_id')->selectRaw("item_id, {$signed} as net")->pluck('net', 'item_id');
        $items = InventoryItem::query()->withTrashed()->whereIn('id', $totals->keys())->get()->keyBy('id');

        return [
            'showEquipment' => true,
            'equipment' => InventorySerial::query()->where('subscriber_id', $subscriber->id)->where('status', InventorySerial::STATUS_INSTALLED)->with('item')->get(),
            'materials' => $totals->filter(fn ($net, $id): bool => (int) $net > 0 && $items->has($id))
                ->map(fn ($net, $id): array => ['item' => $items[$id], 'qty' => (int) $net])->values(),
        ];
    }

    /**
     * Search for pickers (tom-select): ID, name, mobile or PPPoE username.
     */
    public function lookup(Request $request): JsonResponse
    {
        Gate::authorize('subscribers.view');
        $term = Format::toAsciiDigits(trim((string) $request->query('q', '')));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $results = Subscriber::query()
            ->where(fn ($q) => $q->where('code', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")->orWhere('pppoe_username', 'like', "%{$term}%"))
            ->orderBy('name')->limit(20)->get(['id', 'code', 'name', 'phone'])
            ->map(fn (Subscriber $s): array => ['value' => (string) $s->id, 'text' => $s->code.' · '.$s->name.' · '.$s->phone]);

        return response()->json($results);
    }

    public function edit(Subscriber $subscriber): View
    {
        Gate::authorize('subscribers.update');

        return view('subscribers.form', ['subscriber' => $subscriber, 'connection' => null, ...$this->formData()]);
    }

    public function update(SubscriberRequest $request, Subscriber $subscriber): RedirectResponse
    {
        $this->subscribers->update($subscriber, $request->subscriberData(), $request->uploads());

        return redirect()->route('subscribers.show', $subscriber)->with('success', __('Changes saved.'));
    }

    public function destroy(Request $request, Subscriber $subscriber): RedirectResponse
    {
        Gate::authorize('subscribers.delete');

        try {
            $this->subscribers->delete($subscriber);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('subscribers.index')->with('success', __(':name has been deleted.', ['name' => $subscriber->name]));
    }

    public function bulk(Request $request): RedirectResponse
    {
        Gate::authorize('subscribers.sync');

        $data = $request->validate([
            'action' => ['required', Rule::in(['sync'])],
            'ids' => ['required', 'array', 'min:1', 'max:1000'],
            'ids.*' => ['integer'],
        ]);

        $count = 0;
        Subscriber::query()->whereKey($data['ids'])->with(['package', 'router'])->get()
            ->each(function (Subscriber $subscriber) use (&$count): void {
                $count += (int) ($this->network->push($subscriber, reconnect: false) !== null);
            });

        return back()->with('success', __(':count subscribers queued for router sync.', ['count' => num($count)]));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'zones' => Zone::treeOptions(),
            'packages' => Package::query()->active()->orderBy('sort_order')->orderBy('price')->get(),
            'routers' => Router::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'nodes' => NetworkNode::query()->orderBy('type')->orderBy('name')->get()->mapWithKeys(fn (NetworkNode $n) => [$n->id => $n->label()])->all(),
            'upazilas' => Upazila::query()->with('district')->orderBy('name')->get()
                ->mapWithKeys(fn (Upazila $u) => [$u->id => $u->localName().', '.$u->district->localName()])->all(),
            'resellers' => app(ModuleRegistry::class)->isEnabled('resellers')
                ? Reseller::query()->orderBy('name')->get()->mapWithKeys(fn (Reseller $r) => [$r->id => $r->displayName()])->all()
                : [],
        ];
    }
}
