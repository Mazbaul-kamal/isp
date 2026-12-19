<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryHolding;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySerial;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Format;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Every stock change goes through here. Each call locks the item row, so two people
 * issuing the last ONU at the same moment cannot both succeed.
 *
 * Serial-tracked items move by serial (one ledger row per unit); others move by quantity.
 */
class InventoryService
{
    /**
     * Receive stock into the store.
     *
     * @param  list<array{serial: string, mac: string|null}>  $serials  required for serial-tracked items
     * @return int units added
     */
    public function stockIn(InventoryItem $item, int $qty, array $serials, ?string $unitCost, string $reason = 'purchase', ?string $reference = null, ?string $note = null): int
    {
        return DB::transaction(function () use ($item, $qty, $serials, $unitCost, $reason, $reference, $note): int {
            $item = $this->lock($item);

            if ($item->track_serial) {
                $this->assertNewSerials($item, $serials);
                $qty = count($serials);
            }

            if ($qty < 1) {
                throw new InvalidArgumentException(__('Enter a quantity of at least 1.'));
            }

            if ($unitCost !== null && $unitCost !== '') {
                $item->unit_cost = $unitCost;
            }

            $cost = $unitCost !== null && $unitCost !== '' ? $unitCost : null;

            if ($item->track_serial) {
                foreach ($serials as $row) {
                    $serial = $item->serials()->create(['serial' => $row['serial'], 'mac' => $row['mac'], 'status' => InventorySerial::STATUS_IN_STOCK, 'unit_cost' => $cost ?? $item->unit_cost]);
                    $item->stock_qty++;
                    $this->record($item, StockMovement::TYPE_IN, 1, ['reason' => $reason, 'serial_id' => $serial->id, 'unit_cost' => $cost, 'reference' => $reference, 'note' => $note]);
                }
            } else {
                $item->stock_qty += $qty;
                $this->record($item, StockMovement::TYPE_IN, $qty, ['reason' => $reason, 'unit_cost' => $cost, 'reference' => $reference, 'note' => $note]);
            }

            $item->save();

            return $qty;
        });
    }

    /**
     * Take stock out of the store for good (damaged, lost, sold, sent back to the vendor).
     * Faulty serials can be written off too; they were already outside the usable count.
     *
     * @param  list<int>  $serialIds
     */
    public function stockOut(InventoryItem $item, string $reason, int $qty, array $serialIds, ?string $note = null): int
    {
        return DB::transaction(function () use ($item, $reason, $qty, $serialIds, $note): int {
            $item = $this->lock($item);

            if ($item->track_serial) {
                $serials = $this->serials($item, $serialIds, fn (InventorySerial $s): bool => in_array($s->status, [InventorySerial::STATUS_IN_STOCK, InventorySerial::STATUS_FAULTY], true), __('Only serials in the store (good or faulty) can be written off.'));

                foreach ($serials as $serial) {
                    if ($serial->status === InventorySerial::STATUS_IN_STOCK) {
                        $item->stock_qty--;
                    }
                    $serial->update(['status' => InventorySerial::STATUS_WRITTEN_OFF]);
                    $this->record($item, StockMovement::TYPE_OUT, 1, ['reason' => $reason, 'serial_id' => $serial->id, 'note' => $note]);
                }
                $qty = $serials->count();
            } else {
                $this->assertStore($item, $qty);
                $item->stock_qty -= $qty;
                $this->record($item, StockMovement::TYPE_OUT, $qty, ['reason' => $reason, 'note' => $note]);
            }

            $item->save();

            return $qty;
        });
    }

    /**
     * Hand stock from the store to a technician, or install it at a subscriber straight from the store.
     *
     * @param  list<int>  $serialIds
     */
    public function issue(InventoryItem $item, ?User $technician, ?Subscriber $subscriber, int $qty, array $serialIds, ?string $note = null): int
    {
        if (($technician === null) === ($subscriber === null)) {
            throw new InvalidArgumentException(__('Choose either a technician or a subscriber.'));
        }

        return DB::transaction(function () use ($item, $technician, $subscriber, $qty, $serialIds, $note): int {
            $item = $this->lock($item);
            $target = ['to_user_id' => $technician?->id, 'subscriber_id' => $subscriber?->id, 'note' => $note];

            if ($item->track_serial) {
                $serials = $this->serials($item, $serialIds, fn (InventorySerial $s): bool => $s->status === InventorySerial::STATUS_IN_STOCK, __('Only serials that are in the store can be issued.'));

                foreach ($serials as $serial) {
                    $serial->update($technician
                        ? ['status' => InventorySerial::STATUS_ISSUED, 'holder_id' => $technician->id, 'subscriber_id' => null]
                        : ['status' => InventorySerial::STATUS_INSTALLED, 'holder_id' => null, 'subscriber_id' => $subscriber?->id]);
                    $item->stock_qty--;
                    $this->record($item, StockMovement::TYPE_ISSUE, 1, [...$target, 'serial_id' => $serial->id]);
                }
                $qty = $serials->count();
            } else {
                $this->assertStore($item, $qty);
                $item->stock_qty -= $qty;
                $this->record($item, StockMovement::TYPE_ISSUE, $qty, $target);
            }

            if ($technician) {
                $this->adjustHolding($item, $technician, $qty);
            }

            $item->save();

            return $qty;
        });
    }

    /**
     * A technician fits stock they are carrying at a subscriber's premises.
     *
     * @param  list<int>  $serialIds
     */
    public function install(InventoryItem $item, User $technician, Subscriber $subscriber, int $qty, array $serialIds, ?string $note = null): int
    {
        return DB::transaction(function () use ($item, $technician, $subscriber, $qty, $serialIds, $note): int {
            $item = $this->lock($item);
            $row = ['from_user_id' => $technician->id, 'subscriber_id' => $subscriber->id, 'note' => $note];

            if ($item->track_serial) {
                $serials = $this->serials($item, $serialIds, fn (InventorySerial $s): bool => $s->status === InventorySerial::STATUS_ISSUED && $s->holder_id === $technician->id, __('Only serials you are carrying can be installed.'));

                foreach ($serials as $serial) {
                    $serial->update(['status' => InventorySerial::STATUS_INSTALLED, 'holder_id' => null, 'subscriber_id' => $subscriber->id]);
                    $this->record($item, StockMovement::TYPE_INSTALL, 1, [...$row, 'serial_id' => $serial->id]);
                }
                $qty = $serials->count();
            } else {
                $this->assertHolding($item, $technician, $qty);
                $this->record($item, StockMovement::TYPE_INSTALL, $qty, $row);
            }

            $this->adjustHolding($item, $technician, -$qty);

            return $qty;
        });
    }

    /**
     * Bring stock back to the store from a technician or from a subscriber (e.g. an ONU collected after disconnection).
     * For serial-tracked items the serials say where each unit comes from; $faulty puts them aside as faulty.
     *
     * @param  list<int>  $serialIds
     */
    public function returnStock(InventoryItem $item, ?User $technician, ?Subscriber $subscriber, int $qty, array $serialIds, bool $faulty = false, ?string $note = null): int
    {
        return DB::transaction(function () use ($item, $technician, $subscriber, $qty, $serialIds, $faulty, $note): int {
            $item = $this->lock($item);

            if ($item->track_serial) {
                $serials = $this->serials($item, $serialIds, fn (InventorySerial $s): bool => in_array($s->status, [InventorySerial::STATUS_ISSUED, InventorySerial::STATUS_INSTALLED], true), __('Only serials that are with a technician or installed can be returned.'));

                foreach ($serials as $serial) {
                    $holder = $serial->holder_id;
                    $this->record($item, StockMovement::TYPE_RETURN, 1, [
                        'reason' => $faulty ? 'faulty' : null,
                        'serial_id' => $serial->id,
                        'from_user_id' => $holder,
                        'subscriber_id' => $holder === null ? $serial->subscriber_id : null,
                        'note' => $note,
                    ], $faulty ? 0 : 1);

                    if ($holder !== null) {
                        InventoryHolding::query()->where('item_id', $item->id)->where('user_id', $holder)->where('qty', '>', 0)->decrement('qty');
                    }

                    $serial->update(['status' => $faulty ? InventorySerial::STATUS_FAULTY : InventorySerial::STATUS_IN_STOCK, 'holder_id' => null, 'subscriber_id' => null]);
                }

                $qty = $serials->count();
            } else {
                if ($faulty) {
                    throw new InvalidArgumentException(__('Faulty returns are for serial-tracked items. Write damaged material off with Stock out.'));
                }

                if (($technician === null) === ($subscriber === null)) {
                    throw new InvalidArgumentException(__('Choose either a technician or a subscriber.'));
                }

                if ($technician) {
                    $this->assertHolding($item, $technician, $qty);
                    $this->adjustHolding($item, $technician, -$qty);
                } elseif ($subscriber && $qty > $this->installedAt($item, $subscriber)) {
                    throw new InvalidArgumentException(__('Only :qty :unit is recorded at this subscriber.', ['qty' => Format::number($this->installedAt($item, $subscriber)), 'unit' => $item->unitLabel()]));
                }

                $this->record($item, StockMovement::TYPE_RETURN, $qty, ['from_user_id' => $technician?->id, 'subscriber_id' => $subscriber?->id, 'note' => $note], $qty);
            }

            $item->save();

            return $qty;
        });
    }

    /**
     * A faulty unit was repaired and goes back into usable stock.
     */
    public function repair(InventorySerial $serial, ?string $note = null): void
    {
        DB::transaction(function () use ($serial, $note): void {
            $item = $this->lock($serial->item);
            $serial = InventorySerial::query()->lockForUpdate()->findOrFail($serial->id);

            if ($serial->status !== InventorySerial::STATUS_FAULTY) {
                throw new InvalidArgumentException(__('Only faulty serials can be marked as repaired.'));
            }

            $serial->update(['status' => InventorySerial::STATUS_IN_STOCK]);
            $item->stock_qty++;
            $this->record($item, StockMovement::TYPE_IN, 1, ['reason' => 'repaired', 'serial_id' => $serial->id, 'note' => $note]);
            $item->save();
        });
    }

    /**
     * Net quantity of a non-serial item fitted at a subscriber (issued or installed, minus returns).
     */
    public function installedAt(InventoryItem $item, Subscriber $subscriber): int
    {
        $rows = StockMovement::query()->where('item_id', $item->id)->where('subscriber_id', $subscriber->id)
            ->selectRaw('type, SUM(qty) as total')->groupBy('type')->pluck('total', 'type');

        return (int) ($rows[StockMovement::TYPE_ISSUE] ?? 0) + (int) ($rows[StockMovement::TYPE_INSTALL] ?? 0) - (int) ($rows[StockMovement::TYPE_RETURN] ?? 0);
    }

    public function holdingOf(InventoryItem $item, User $technician): int
    {
        return (int) InventoryHolding::query()->where('item_id', $item->id)->where('user_id', $technician->id)->value('qty');
    }

    /**
     * How many units sit where, for the item page.
     *
     * @return array{store: int, technicians: int, installed: int, faulty: int}
     */
    public function summary(InventoryItem $item): array
    {
        $technicians = (int) $item->holdings()->sum('qty');

        if ($item->track_serial) {
            $counts = $item->serials()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

            return ['store' => $item->stock_qty, 'technicians' => $technicians, 'installed' => (int) ($counts[InventorySerial::STATUS_INSTALLED] ?? 0), 'faulty' => (int) ($counts[InventorySerial::STATUS_FAULTY] ?? 0)];
        }

        $rows = $item->movements()->whereNotNull('subscriber_id')->selectRaw('type, SUM(qty) as total')->groupBy('type')->pluck('total', 'type');
        $installed = (int) ($rows[StockMovement::TYPE_ISSUE] ?? 0) + (int) ($rows[StockMovement::TYPE_INSTALL] ?? 0) - (int) ($rows[StockMovement::TYPE_RETURN] ?? 0);

        return ['store' => $item->stock_qty, 'technicians' => $technicians, 'installed' => $installed, 'faulty' => 0];
    }

    /**
     * Parse the stock-in serial box: one unit per line, "SERIAL" or "SERIAL, MAC".
     *
     * @return list<array{serial: string, mac: string|null}>
     */
    public static function parseSerials(string $text): array
    {
        $rows = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $parts = array_map('trim', preg_split('/[,;\t]/', $line, 2) ?: []);

            if (($parts[0] ?? '') === '') {
                continue;
            }

            $mac = isset($parts[1]) && $parts[1] !== '' ? strtoupper(str_replace('-', ':', $parts[1])) : null;
            $rows[] = ['serial' => strtoupper($parts[0]), 'mac' => $mac];
        }

        return $rows;
    }

    private function lock(InventoryItem $item): InventoryItem
    {
        return InventoryItem::query()->withTrashed()->lockForUpdate()->findOrFail($item->id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function record(InventoryItem $item, string $type, int $qty, array $attributes, int $storeDelta = 0): void
    {
        StockMovement::query()->create([
            ...$attributes,
            'item_id' => $item->id,
            'type' => $type,
            'qty' => $qty,
            'store_after' => $item->stock_qty += $storeDelta,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * @param  list<array{serial: string, mac: string|null}>  $serials
     */
    private function assertNewSerials(InventoryItem $item, array $serials): void
    {
        if ($serials === []) {
            throw new InvalidArgumentException(__('Enter at least one serial number.'));
        }

        $numbers = array_column($serials, 'serial');
        $repeated = array_keys(array_filter(array_count_values($numbers), fn (int $n): bool => $n > 1));

        if ($repeated !== []) {
            throw new InvalidArgumentException(__('Serial :serial is listed more than once.', ['serial' => $repeated[0]]));
        }

        $existing = $item->serials()->whereIn('serial', $numbers)->value('serial');

        if ($existing !== null) {
            throw new InvalidArgumentException(__('Serial :serial is already in the system.', ['serial' => $existing]));
        }
    }

    /**
     * Load and lock the chosen serials of this item and check each is in the expected state.
     *
     * @param  list<int>  $ids
     * @param  callable(InventorySerial): bool  $allowed
     * @return Collection<int, InventorySerial>
     */
    private function serials(InventoryItem $item, array $ids, callable $allowed, string $message): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($ids === []) {
            throw new InvalidArgumentException(__('Choose at least one serial.'));
        }

        $serials = InventorySerial::query()->where('item_id', $item->id)->whereIn('id', $ids)->lockForUpdate()->get();

        if ($serials->count() !== count($ids) || $serials->contains(fn (InventorySerial $s): bool => ! $allowed($s))) {
            throw new InvalidArgumentException($message);
        }

        return $serials;
    }

    private function assertStore(InventoryItem $item, int $qty): void
    {
        if ($qty < 1) {
            throw new InvalidArgumentException(__('Enter a quantity of at least 1.'));
        }

        if ($qty > $item->stock_qty) {
            throw new InvalidArgumentException(__('Only :qty :unit in the store.', ['qty' => Format::number($item->stock_qty), 'unit' => $item->unitLabel()]));
        }
    }

    private function assertHolding(InventoryItem $item, User $technician, int $qty): void
    {
        if ($qty < 1) {
            throw new InvalidArgumentException(__('Enter a quantity of at least 1.'));
        }

        $held = $this->holdingOf($item, $technician);

        if ($qty > $held) {
            throw new InvalidArgumentException(__(':name is carrying only :qty :unit.', ['name' => $technician->name, 'qty' => Format::number($held), 'unit' => $item->unitLabel()]));
        }
    }

    private function adjustHolding(InventoryItem $item, User $technician, int $delta): void
    {
        $holding = InventoryHolding::query()->lockForUpdate()->firstOrCreate(['item_id' => $item->id, 'user_id' => $technician->id], ['qty' => 0]);
        $holding->qty = max(0, $holding->qty + $delta);
        $holding->save();
    }
}
