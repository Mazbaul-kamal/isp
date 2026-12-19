<?php

namespace App\Modules\Inventory\DataTables;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\StockMovement;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The stock ledger, for all items or (on the item page) for one.
 *
 * @extends DataTable<StockMovement>
 */
class StockMovementDataTable extends DataTable
{
    public ?InventoryItem $item = null;

    public function title(): string
    {
        return $this->item ? __('Stock ledger').' — '.$this->item->name : __('Stock ledger');
    }

    public function query(Request $request): Builder
    {
        return StockMovement::query()
            ->with(['item:id,name,name_bn,unit', 'serial:id,serial,mac', 'fromUser:id,name', 'toUser:id,name', 'subscriber:id,code,name', 'creator:id,name'])
            ->when($this->item, fn (Builder $q) => $q->where('item_id', $this->item?->id));
    }

    public function columns(): array
    {
        $types = ['in' => 'success', 'out' => 'danger', 'issue' => 'info', 'install' => 'primary', 'return' => 'warning'];

        return array_values(array_filter([
            Column::make('created_at', __('Date'))->orderable()->class('text-nowrap')
                ->render(fn (StockMovement $m): string => e(Format::dateTime($m->created_at)))
                ->exportUsing(fn (StockMovement $m): string => (string) $m->created_at?->toDateTimeString()),
            $this->item ? null : Column::make('item_id', __('Item'))->orderable()
                ->render(fn (StockMovement $m): string => '<a href="'.e(route('inventory.items.show', $m->item_id)).'">'.e($m->item->localName()).'</a>')
                ->exportUsing(fn (StockMovement $m): string => $m->item->name),
            Column::make('type', __('Type'))->orderable()
                ->render(fn (StockMovement $m): string => '<span class="badge bg-'.($types[$m->type] ?? 'secondary').'-subtle text-'.($types[$m->type] ?? 'secondary').'-emphasis">'.e($m->typeLabel()).'</span>'
                    .($m->reasonLabel() ? '<div class="small text-body-secondary">'.e($m->reasonLabel()).'</div>' : ''))
                ->exportUsing(fn (StockMovement $m): string => $m->typeLabel().($m->reasonLabel() ? ' ('.$m->reasonLabel().')' : '')),
            Column::make('qty', __('Quantity'))->orderable()->class('text-end text-nowrap')
                ->searchable(fn (Builder $q, string $term) => $q->whereHas('serial', fn (Builder $s) => $s->where('serial', 'like', "%{$term}%")->orWhere('mac', 'like', "%{$term}%"))->orWhere('reference', 'like', "%{$term}%")->orWhere('note', 'like', "%{$term}%"))
                ->render(fn (StockMovement $m): string => '<span class="fw-medium">'.e(Format::number($m->qty)).'</span> <span class="small text-body-secondary">'.e($m->item->unitLabel()).'</span>'
                    .($m->serial ? '<div class="small font-monospace">'.e($m->serial->serial).'</div>' : ''))
                ->exportUsing(fn (StockMovement $m): string => $m->qty.($m->serial ? ' '.$m->serial->serial : '')),
            Column::make('party', __('From / to'))->column(null)
                ->render(fn (StockMovement $m): string => $this->party($m, true))
                ->exportUsing(fn (StockMovement $m): string => $this->party($m, false)),
            Column::make('store_after', __('Store after'))->orderable()->class('text-end')
                ->render(fn (StockMovement $m): string => e(Format::number($m->store_after))),
            Column::make('note', __('Note'))->column(null)
                ->render(fn (StockMovement $m): string => '<span class="small">'.e(implode(' · ', array_filter([$m->reference, $m->note]))).'</span>'.($m->creator ? '<div class="small text-body-secondary">'.e(__('by :name', ['name' => $m->creator->name])).'</div>' : ''))
                ->exportUsing(fn (StockMovement $m): string => implode(' · ', array_filter([$m->reference, $m->note]))),
        ]));
    }

    private function party(StockMovement $m, bool $html): string
    {
        $parts = [];

        if ($m->fromUser) {
            $parts[] = __('from :name', ['name' => $m->fromUser->name]);
        }

        if ($m->toUser) {
            $parts[] = __('to :name', ['name' => $m->toUser->name]);
        }

        if ($m->subscriber) {
            $label = $m->subscriber->code.' '.$m->subscriber->name;
            $parts[] = $m->type === StockMovement::TYPE_RETURN ? __('from :name', ['name' => $label]) : __('at :name', ['name' => $label]);
        }

        if (! $html) {
            return implode(', ', $parts);
        }

        if ($m->subscriber) {
            return '<span class="small">'.e(implode(', ', $parts)).'</span> <a href="'.e(route('subscribers.show', $m->subscriber)).'" class="small" aria-label="'.e(__('Open subscriber')).'"><i class="bi bi-box-arrow-up-right"></i></a>';
        }

        return '<span class="small">'.e($parts === [] ? '—' : implode(', ', $parts)).'</span>';
    }

    public function filters(): array
    {
        $technicians = User::query()->whereHas('inventoryHoldings')->orderBy('name')->pluck('name', 'id')->all();

        return array_values(array_filter([
            Filter::select('type', __('Type'), array_map(fn (string $label): string => __($label), StockMovement::TYPES)),
            $this->item ? null : Filter::select('item_id', __('Item'), InventoryItem::query()->orderBy('name')->get()->mapWithKeys(fn (InventoryItem $i) => [$i->id => $i->localName()])->all()),
            Filter::select('technician', __('Technician'), $technicians)
                ->using(fn (Builder $q, mixed $value) => $q->where(fn (Builder $w) => $w->where('from_user_id', (int) $value)->orWhere('to_user_id', (int) $value))),
            Filter::dateRange('created_at', __('Date')),
        ]));
    }

    public function defaultOrder(): array
    {
        return ['created_at', 'desc'];
    }
}
