<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Inventory\Http\Requests\IssueRequest;
use App\Modules\Inventory\Http\Requests\ReturnRequest;
use App\Modules\Inventory\Http\Requests\StockInRequest;
use App\Modules\Inventory\Http\Requests\StockOutRequest;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySerial;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\InventoryService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Stock in, stock out, issue and return for one item, each from an offcanvas form on the item page or list.
 */
class StockController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function stockInForm(InventoryItem $item): View
    {
        Gate::authorize('inventory.stock');

        return view('inventory.stock.in', ['item' => $item, 'reasons' => $this->labels(array_diff_key(StockMovement::IN_REASONS, ['repaired' => true]))]);
    }

    public function stockIn(StockInRequest $request, InventoryItem $item): JsonResponse|RedirectResponse
    {
        return $this->attempt($request, $item, fn (): int => $this->inventory->stockIn(
            $item, $request->qty(), $item->track_serial ? $request->serialRows() : [], $request->input('unit_cost'),
            (string) $request->input('reason'), $request->input('reference'), $request->input('note'),
        ), __(':qty :unit added to the store.', ['qty' => ':qty', 'unit' => $item->unitLabel()]));
    }

    public function stockOutForm(InventoryItem $item): View
    {
        Gate::authorize('inventory.stock');

        return view('inventory.stock.out', [
            'item' => $item,
            'reasons' => $this->labels(StockMovement::OUT_REASONS),
            'serials' => $this->serialOptions($item, [InventorySerial::STATUS_IN_STOCK, InventorySerial::STATUS_FAULTY]),
        ]);
    }

    public function stockOut(StockOutRequest $request, InventoryItem $item): JsonResponse|RedirectResponse
    {
        return $this->attempt($request, $item, fn (): int => $this->inventory->stockOut(
            $item, (string) $request->input('reason'), $request->qty(), $request->serialIds(), $request->input('note'),
        ), __(':qty :unit written off.', ['qty' => ':qty', 'unit' => $item->unitLabel()]));
    }

    public function issueForm(InventoryItem $item): View
    {
        Gate::authorize('inventory.issue');

        return view('inventory.stock.issue', [
            'item' => $item,
            'technicians' => $this->technicians(),
            'serials' => $this->serialOptions($item, [InventorySerial::STATUS_IN_STOCK]),
        ]);
    }

    public function issue(IssueRequest $request, InventoryItem $item): JsonResponse|RedirectResponse
    {
        return $this->attempt($request, $item, fn (): int => $this->inventory->issue(
            $item, $request->technician(), $request->subscriber(), $request->qty(), $request->serialIds(), $request->input('note'),
        ), __(':qty :unit issued.', ['qty' => ':qty', 'unit' => $item->unitLabel()]));
    }

    public function returnForm(InventoryItem $item): View
    {
        Gate::authorize('inventory.issue');

        return view('inventory.stock.return', [
            'item' => $item,
            'holders' => $item->holdings()->where('qty', '>', 0)->with('user:id,name')->get()
                ->mapWithKeys(fn ($h) => [$h->user_id => $h->user->name.' ('.Format::number($h->qty).' '.$item->unitLabel().')'])->all(),
            'serials' => InventorySerial::query()->where('item_id', $item->id)
                ->whereIn('status', [InventorySerial::STATUS_ISSUED, InventorySerial::STATUS_INSTALLED])
                ->with(['holder:id,name', 'subscriber:id,code,name'])->orderBy('serial')->get()
                ->mapWithKeys(fn (InventorySerial $s) => [$s->id => $s->label().' — '.($s->holder->name ?? ($s->subscriber ? $s->subscriber->code.' '.$s->subscriber->name : ''))])->all(),
        ]);
    }

    public function returnStock(ReturnRequest $request, InventoryItem $item): JsonResponse|RedirectResponse
    {
        return $this->attempt($request, $item, fn (): int => $this->inventory->returnStock(
            $item, $request->technician(), $request->subscriber(), $request->qty(), $request->serialIds(), $request->boolean('faulty'), $request->input('note'),
        ), __(':qty :unit returned to the store.', ['qty' => ':qty', 'unit' => $item->unitLabel()]));
    }

    public function repair(Request $request, InventorySerial $serial): JsonResponse|RedirectResponse
    {
        Gate::authorize('inventory.stock');

        try {
            $this->inventory->repair($serial);
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __(':serial is back in usable stock.', ['serial' => $serial->serial]));
    }

    /**
     * @param  callable(): int  $action
     */
    private function attempt(Request $request, InventoryItem $item, callable $action, string $message): JsonResponse|RedirectResponse
    {
        try {
            $qty = $action();
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, str_replace(':qty', Format::number($qty), $message), route('inventory.items.show', $item));
    }

    /**
     * Staff who can carry stock (the technician app permission).
     *
     * @return array<int, string>
     */
    private function technicians(): array
    {
        return User::permission('inventory.use')->active()->orderBy('name')->get(['id', 'name', 'phone'])
            ->mapWithKeys(fn (User $u) => [$u->id => $u->name.($u->phone ? ' · '.$u->phone : '')])->all();
    }

    /**
     * @param  list<string>  $statuses
     * @return array<int, string>
     */
    private function serialOptions(InventoryItem $item, array $statuses): array
    {
        if (! $item->track_serial) {
            return [];
        }

        return InventorySerial::query()->where('item_id', $item->id)->whereIn('status', $statuses)->orderBy('serial')->get()
            ->mapWithKeys(fn (InventorySerial $s) => [$s->id => $s->label().($s->status === InventorySerial::STATUS_FAULTY ? ' ('.__('Faulty').')' : '')])->all();
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    private function labels(array $labels): array
    {
        return array_map(fn (string $label): string => __($label), $labels);
    }
}
