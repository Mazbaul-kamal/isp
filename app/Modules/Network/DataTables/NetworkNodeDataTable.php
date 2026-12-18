<?php

namespace App\Modules\Network\DataTables;

use App\Models\User;
use App\Modules\Network\Models\NetworkNode;
use App\Modules\Network\Models\Zone;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<NetworkNode>
 */
class NetworkNodeDataTable extends DataTable
{
    public function title(): string
    {
        return __('POP, OLT & Boxes');
    }

    public function query(Request $request): Builder
    {
        return NetworkNode::query()->with(['zone:id,name,name_bn', 'parent:id,type,name,code'])->withCount('children');
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('name', __('Name'))->searchable()->orderable()
                ->render(fn (NetworkNode $n): string => '<div class="d-flex align-items-center gap-2"><span class="avatar avatar-sm avatar-initials"><i class="bi bi-'.e(NetworkNode::ICONS[$n->type] ?? 'circle').'"></i></span><div><span class="fw-medium">'.e($n->name).'</span>'
                    .'<div class="small text-body-secondary">'.e(__(NetworkNode::TYPES[$n->type] ?? $n->type)).'</div></div></div>')
                ->exportUsing(fn (NetworkNode $n): string => $n->name),
            Column::make('type', __('Type'))->orderable()->hidden()
                ->render(fn (NetworkNode $n): string => e(__(NetworkNode::TYPES[$n->type] ?? $n->type))),
            Column::make('code', __('Code'))->searchable()->orderable()
                ->render(fn (NetworkNode $n): string => $n->code ? '<code>'.e($n->code).'</code>' : '—'),
            Column::make('parent', __('Connected from'))->column(null)
                ->render(fn (NetworkNode $n): string => e($n->parent?->label() ?? '—')),
            Column::make('zone', __('Zone'))->column(null)
                ->render(fn (NetworkNode $n): string => e($n->zone?->localName() ?? '—')),
            Column::make('total_ports', __('Ports'))->orderable()
                ->render(fn (NetworkNode $n): string => $n->total_ports ? e(Format::number($n->total_ports)) : '—'),
            Column::make('address', __('Location'))->searchable()
                ->render(fn (NetworkNode $n): string => e($n->address ?? '').($n->latitude ? ' <a href="https://www.google.com/maps?q='.e((string) $n->latitude).','.e((string) $n->longitude).'" target="_blank" rel="noopener" title="'.e(__('Open map')).'"><i class="bi bi-geo-alt"></i></a>' : '')),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (NetworkNode $n): string => $actor instanceof User && $actor->can('zones.manage')
                    ? '<div class="d-flex justify-content-end gap-1"><button type="button" class="btn btn-sm btn-ghost" data-remote-offcanvas="'.e(route('nodes.edit', $n)).'"><i class="bi bi-pencil"></i><span class="visually-hidden">'.e(__('Edit')).'</span></button>'
                        .Html::actions([['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('nodes.destroy', $n), 'method' => 'delete', 'confirm' => __('Delete :name?', ['name' => $n->name])]]).'</div>'
                    : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('type', __('Type'), collect(NetworkNode::TYPES)->map(fn (string $t): string => __($t))->all()),
            Filter::select('zone_id', __('Zone'), Zone::treeOptions()),
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
