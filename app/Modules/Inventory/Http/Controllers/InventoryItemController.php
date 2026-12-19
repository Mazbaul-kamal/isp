<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\DataTables\InventoryItemDataTable;
use App\Modules\Inventory\DataTables\InventorySerialDataTable;
use App\Modules\Inventory\DataTables\StockMovementDataTable;
use App\Modules\Inventory\Http\Requests\InventoryItemRequest;
use App\Modules\Inventory\Models\InventoryHolding;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InventoryItemController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request, InventoryItemDataTable $table): Response|View
    {
        Gate::authorize('inventory.view');

        return $table->respond($request) ?? view('inventory.items.index', [
            'table' => $table,
            'stats' => [
                'items' => InventoryItem::query()->count(),
                'value' => (float) InventoryItem::query()->selectRaw('COALESCE(SUM(stock_qty * unit_cost), 0) as total')->value('total'),
                'low' => InventoryItem::query()->active()->lowStock()->count(),
                'technicians' => (int) InventoryHolding::query()->whereHas('item')->sum('qty'),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('inventory.manage');

        return view('inventory.items.form', ['item' => new InventoryItem(['category' => 'onu', 'unit' => 'pcs', 'track_serial' => true, 'is_active' => true]), 'locked' => false]);
    }

    public function store(InventoryItemRequest $request): JsonResponse|RedirectResponse
    {
        $item = InventoryItem::query()->create([...$request->validated(), 'unit_cost' => $request->input('unit_cost') ?: 0, 'low_stock_level' => $request->integer('low_stock_level')]);

        return $this->done($request, __(':name has been added.', ['name' => $item->name]), route('inventory.items.show', $item));
    }

    public function show(Request $request, InventoryItem $item, StockMovementDataTable $ledger, InventorySerialDataTable $serials): Response|View
    {
        Gate::authorize('inventory.view');
        $ledger->item = $item;
        $serials->item = $item;

        return $ledger->respond($request) ?? view('inventory.items.show', [
            'item' => $item,
            'ledger' => $ledger,
            'serialsTable' => $serials,
            'summary' => $this->inventory->summary($item),
            'holders' => $item->holdings()->where('qty', '>', 0)->with('user:id,name,phone')->orderByDesc('qty')->get(),
        ]);
    }

    public function edit(InventoryItem $item): View
    {
        Gate::authorize('inventory.manage');

        return view('inventory.items.form', ['item' => $item, 'locked' => $item->stock_qty > 0 || $item->movements()->exists()]);
    }

    public function update(InventoryItemRequest $request, InventoryItem $item): JsonResponse|RedirectResponse
    {
        $item->update([...$request->validated(), 'unit_cost' => $request->input('unit_cost') ?: 0, 'low_stock_level' => $request->integer('low_stock_level')]);

        return $this->done($request, __('Changes saved.'), route('inventory.items.show', $item));
    }

    public function destroy(Request $request, InventoryItem $item): JsonResponse|RedirectResponse
    {
        Gate::authorize('inventory.manage');

        if ($item->stock_qty > 0 || $item->holdings()->where('qty', '>', 0)->exists()) {
            return $this->failed($request, __('Clear the stock first: this item still has units in the store or with technicians.'));
        }

        $item->delete();
        activity('inventory')->performedOn($item)->event('deleted')->log('Inventory item deleted');

        return redirect()->route('inventory.items.index')->with('success', __(':name has been deleted.', ['name' => $item->name]));
    }
}
