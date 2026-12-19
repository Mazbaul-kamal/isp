<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Inventory\DataTables\InventorySerialDataTable;
use App\Modules\Inventory\DataTables\StockMovementDataTable;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySerial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only inventory views: the full ledger, serial lookup and what each technician is carrying.
 */
class InventoryReportController extends Controller
{
    public function movements(Request $request, StockMovementDataTable $table): Response|View
    {
        Gate::authorize('inventory.view');

        return $table->respond($request) ?? view('inventory.movements', ['table' => $table]);
    }

    public function serials(Request $request, InventorySerialDataTable $table): Response|View
    {
        Gate::authorize('inventory.view');

        return $table->respond($request) ?? view('inventory.serials', ['table' => $table]);
    }

    /**
     * JSON/export feed for the serials table on an item page.
     */
    public function itemSerials(Request $request, InventoryItem $item, InventorySerialDataTable $table): Response
    {
        Gate::authorize('inventory.view');
        $table->item = $item;

        return $table->respond($request) ?? redirect()->route('inventory.items.show', $item);
    }

    public function holdings(): View
    {
        Gate::authorize('inventory.view');

        $technicians = User::query()->whereHas('inventoryHoldings')
            ->with(['inventoryHoldings' => fn ($q) => $q->whereHas('item')->with('item')])
            ->orderBy('name')->get();

        $serials = InventorySerial::query()->where('status', InventorySerial::STATUS_ISSUED)->whereNotNull('holder_id')
            ->get(['id', 'item_id', 'serial', 'holder_id'])->groupBy(fn (InventorySerial $s): string => $s->holder_id.'-'.$s->item_id);

        return view('inventory.holdings', ['technicians' => $technicians, 'serials' => $serials]);
    }
}
