<?php

namespace App\Modules\Technician\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Inventory\Http\Requests\InstallRequest;
use App\Modules\Inventory\Models\InventoryHolding;
use App\Modules\Inventory\Models\InventorySerial;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Format;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Technician app: the stock I am carrying, and fitting it at a customer's premises.
 * Taking stock from and returning it to the store is done by the storekeeper in the office panel.
 */
class TechnicianStockController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $user = $this->user($request);

        return view('technician.stock', [
            'holdings' => $this->holdings($user),
            'serials' => $this->carriedSerials($user)->groupBy('item_id'),
            'recent' => StockMovement::query()->where(fn ($q) => $q->where('from_user_id', $user->id)->orWhere('to_user_id', $user->id))
                ->with(['item:id,name,name_bn,unit', 'serial:id,serial', 'subscriber:id,code,name'])->latest('id')->limit(15)->get(),
        ]);
    }

    public function installForm(Request $request): View
    {
        $user = $this->user($request);
        $subscriber = $request->filled('subscriber') ? Subscriber::query()->find($request->integer('subscriber')) : null;

        return view('technician.stock-install', [
            'holdings' => $this->holdings($user),
            'serials' => $this->carriedSerials($user)->groupBy('item_id'),
            'subscriber' => $subscriber,
            'ticket' => $request->integer('ticket') ?: null,
        ]);
    }

    public function install(InstallRequest $request): RedirectResponse
    {
        $user = $this->user($request);
        $item = $request->item();
        $subscriber = $request->subscriber();

        try {
            $qty = $this->inventory->install($item, $user, $subscriber, $request->qty(), $request->serialIds(), $request->input('note'));
        } catch (InvalidArgumentException $e) {
            return back()->exceptInput(...self::PRIVATE_INPUT)->with('error', $e->getMessage());
        }

        $message = __(':qty :unit of :item recorded at :name.', ['qty' => Format::number($qty), 'unit' => $item->unitLabel(), 'item' => $item->localName(), 'name' => $subscriber->name]);

        return $request->filled('ticket')
            ? redirect()->route('technician.ticket', $request->integer('ticket'))->with('success', $message)
            : redirect()->route('technician.stock')->with('success', $message);
    }

    /**
     * @return Collection<int, InventoryHolding>
     */
    private function holdings(User $user): Collection
    {
        return InventoryHolding::query()->where('user_id', $user->id)->where('qty', '>', 0)->whereHas('item')->with('item')->get()
            ->sortBy(fn (InventoryHolding $h): string => $h->item->localName())->values();
    }

    /**
     * @return Collection<int, InventorySerial>
     */
    private function carriedSerials(User $user): Collection
    {
        return InventorySerial::query()->where('holder_id', $user->id)->where('status', InventorySerial::STATUS_ISSUED)->orderBy('serial')->get();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
