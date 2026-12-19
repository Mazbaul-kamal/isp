<?php

namespace App\Modules\Inventory\DataTables;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySerial;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Where is serial X? Every tracked unit with its current place.
 *
 * @extends DataTable<InventorySerial>
 */
class InventorySerialDataTable extends DataTable
{
    public ?InventoryItem $item = null;

    public function title(): string
    {
        return __('Serial numbers');
    }

    public function query(Request $request): Builder
    {
        return InventorySerial::query()->with(['item:id,name,name_bn', 'holder:id,name', 'subscriber:id,code,name'])
            ->when($this->item, fn (Builder $q) => $q->where('item_id', $this->item?->id));
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return array_values(array_filter([
            Column::make('serial', __('Serial'))->orderable()
                ->searchable(fn (Builder $q, string $term) => $q->where('serial', 'like', "%{$term}%")->orWhere('mac', 'like', "%{$term}%"))
                ->render(fn (InventorySerial $s): string => '<span class="font-monospace fw-medium">'.e($s->serial).'</span>'.($s->mac ? '<div class="small text-body-secondary font-monospace">'.e($s->mac).'</div>' : ''))
                ->exportUsing(fn (InventorySerial $s): string => $s->serial),
            Column::make('mac', __('MAC'))->hidden()->render(fn (InventorySerial $s): string => e((string) $s->mac)),
            $this->item ? null : Column::make('item_id', __('Item'))->orderable()
                ->render(fn (InventorySerial $s): string => '<a href="'.e(route('inventory.items.show', $s->item_id)).'">'.e($s->item->localName()).'</a>')
                ->exportUsing(fn (InventorySerial $s): string => $s->item->name),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (InventorySerial $s): string => Html::badge($s->status, $s->statusLabel()))
                ->exportUsing(fn (InventorySerial $s): string => $s->statusLabel()),
            Column::make('where', __('Where'))->column(null)
                ->render(fn (InventorySerial $s): string => match (true) {
                    $s->holder !== null => '<i class="bi bi-person-badge me-1"></i>'.e($s->holder->name),
                    $s->subscriber !== null => '<a href="'.e(route('subscribers.show', $s->subscriber)).'"><i class="bi bi-house me-1"></i>'.e($s->subscriber->code.' '.$s->subscriber->name).'</a>',
                    in_array($s->status, [InventorySerial::STATUS_IN_STOCK, InventorySerial::STATUS_FAULTY], true) => '<i class="bi bi-building me-1"></i>'.e(__('Store')),
                    default => '—',
                })
                ->exportUsing(fn (InventorySerial $s): string => $s->holder->name ?? ($s->subscriber ? $s->subscriber->code.' '.$s->subscriber->name : '')),
            Column::make('updated_at', __('Last moved'))->orderable()->class('text-nowrap')
                ->render(fn (InventorySerial $s): string => e(Format::date($s->updated_at))),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (InventorySerial $s): string => $s->status === InventorySerial::STATUS_FAULTY && $actor instanceof User && $actor->can('inventory.stock')
                    ? Html::actions([['label' => __('Mark repaired'), 'icon' => 'wrench-adjustable', 'url' => route('inventory.serials.repair', $s), 'method' => 'post', 'confirm' => __('Put :serial back into usable stock?', ['serial' => $s->serial])]])
                    : ''),
        ]));
    }

    public function filters(): array
    {
        $filters = [Filter::select('status', __('Status'), array_map(fn (string $label): string => __($label), InventorySerial::STATUSES))];

        if (! $this->item) {
            $filters[] = Filter::select('item_id', __('Item'), InventoryItem::query()->where('track_serial', true)->orderBy('name')->get()->mapWithKeys(fn (InventoryItem $i) => [$i->id => $i->localName()])->all());
        }

        return $filters;
    }

    public function defaultOrder(): array
    {
        return ['updated_at', 'desc'];
    }
}
