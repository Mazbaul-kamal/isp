<?php

namespace App\Modules\Inventory\DataTables;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryItem;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<InventoryItem>
 */
class InventoryItemDataTable extends DataTable
{
    public function title(): string
    {
        return __('Inventory');
    }

    public function query(Request $request): Builder
    {
        return InventoryItem::query()->withSum('holdings as with_technicians', 'qty');
    }

    public function columns(): array
    {
        $actor = auth()->user();
        $can = fn (string $permission): bool => $actor instanceof User && $actor->can($permission);

        return [
            Column::make('name', __('Item'))->orderable()
                ->searchable(fn (Builder $q, string $term) => $q->where('name', 'like', "%{$term}%")->orWhere('name_bn', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"))
                ->render(fn (InventoryItem $i): string => '<a href="'.e(route('inventory.items.show', $i)).'" class="fw-medium">'.e($i->localName()).'</a>'
                    .'<div class="small text-body-secondary">'.e(implode(' · ', array_filter([$i->sku, $i->track_serial ? __('Serial tracked') : null]))).'</div>')
                ->exportUsing(fn (InventoryItem $i): string => $i->name),
            Column::make('category', __('Category'))->orderable()
                ->render(fn (InventoryItem $i): string => e($i->categoryLabel())),
            Column::make('stock_qty', __('In store'))->orderable()->class('text-end text-nowrap')
                ->render(fn (InventoryItem $i): string => '<span class="fw-semibold">'.e(Format::number($i->stock_qty)).'</span> <span class="small text-body-secondary">'.e($i->unitLabel()).'</span>'
                    .($i->isLowStock() ? '<div>'.Html::badge('low_stock', __('Low stock')).'</div>' : ''))
                ->exportUsing(fn (InventoryItem $i): string => (string) $i->stock_qty),
            Column::make('with_technicians', __('With technicians'))->orderable()->class('text-end')
                ->render(fn (InventoryItem $i): string => e(Format::number((int) $i->getAttribute('with_technicians'))))
                ->exportUsing(fn (InventoryItem $i): string => (string) (int) $i->getAttribute('with_technicians')),
            Column::make('unit_cost', __('Unit cost'))->orderable()->class('text-end')
                ->render(fn (InventoryItem $i): string => e(Format::money($i->unit_cost))),
            Column::make('value', __('Stock value'))->column(null)->class('text-end')
                ->render(fn (InventoryItem $i): string => e(Format::money($i->stockValue())))
                ->exportUsing(fn (InventoryItem $i): string => number_format($i->stockValue(), 2, '.', '')),
            Column::make('is_active', __('Status'))->orderable()
                ->render(fn (InventoryItem $i): string => Html::badge($i->is_active ? 'active' : 'inactive'))
                ->exportUsing(fn (InventoryItem $i): string => $i->is_active ? __('Active') : __('Inactive')),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end text-nowrap')
                ->render(function (InventoryItem $i) use ($can): string {
                    $buttons = [];

                    if ($can('inventory.stock')) {
                        $buttons[] = '<button type="button" class="btn btn-sm btn-white" data-remote-offcanvas="'.e(route('inventory.items.stock-in', $i)).'"><i class="bi bi-box-arrow-in-down"></i> '.e(__('Stock in')).'</button>';
                    }

                    if ($can('inventory.issue')) {
                        $buttons[] = '<button type="button" class="btn btn-sm btn-white" data-remote-offcanvas="'.e(route('inventory.items.issue', $i)).'"><i class="bi bi-box-arrow-up-right"></i> '.e(__('Issue')).'</button>';
                    }

                    return '<div class="d-flex justify-content-end gap-1">'.implode('', $buttons).'</div>';
                }),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('category', __('Category'), array_map(fn (string $label): string => __($label), InventoryItem::CATEGORIES)),
            Filter::select('stock', __('Stock'), ['low' => __('Low stock'), 'empty' => __('Out of stock')])
                ->using(fn (Builder $q, mixed $value) => $value === 'low' ? $q->where('low_stock_level', '>', 0)->whereColumn('stock_qty', '<=', 'low_stock_level') : $q->where('stock_qty', 0)),
            Filter::select('is_active', __('Status'), ['1' => __('Active'), '0' => __('Inactive')]),
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
