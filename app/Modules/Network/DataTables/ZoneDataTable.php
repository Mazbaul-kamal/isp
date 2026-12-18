<?php

namespace App\Modules\Network\DataTables;

use App\Models\User;
use App\Modules\Network\Models\Zone;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<Zone>
 */
class ZoneDataTable extends DataTable
{
    public function title(): string
    {
        return __('Zones & Areas');
    }

    public function query(Request $request): Builder
    {
        return Zone::query()->with(['parent:id,name,name_bn', 'upazila:id,name,bn_name'])->withCount('children');
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('name', __('Zone'))->searchable(fn (Builder $q, string $s) => $q->where('name', 'like', "%{$s}%")->orWhere('name_bn', 'like', "%{$s}%"))->orderable()
                ->render(fn (Zone $z): string => '<span class="fw-medium">'.e($z->name).'</span>'.($z->name_bn ? '<div class="small text-body-secondary">'.e($z->name_bn).'</div>' : ''))
                ->exportUsing(fn (Zone $z): string => $z->name),
            Column::make('code', __('Code'))->searchable()->orderable()
                ->render(fn (Zone $z): string => $z->code ? '<code>'.e($z->code).'</code>' : '—'),
            Column::make('parent', __('Parent zone'))->column(null)
                ->render(fn (Zone $z): string => e($z->parent?->localName() ?? '—')),
            Column::make('upazila', __('Upazila'))->column(null)
                ->render(fn (Zone $z): string => e($z->upazila?->localName() ?? '—')),
            Column::make('children_count', __('Sub-zones'))->orderable()
                ->render(fn (Zone $z): string => e(Format::number($z->children_count))),
            Column::make('is_active', __('Status'))->orderable()
                ->render(fn (Zone $z): string => Html::badge($z->is_active ? 'active' : 'inactive'))
                ->exportUsing(fn (Zone $z): string => $z->is_active ? __('Active') : __('Inactive')),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (Zone $z): string => $actor instanceof User && $actor->can('zones.manage')
                    ? '<div class="d-flex justify-content-end gap-1"><button type="button" class="btn btn-sm btn-ghost" data-remote-offcanvas="'.e(route('zones.edit', $z)).'"><i class="bi bi-pencil"></i><span class="visually-hidden">'.e(__('Edit')).'</span></button>'
                        .Html::actions([['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('zones.destroy', $z), 'method' => 'delete', 'confirm' => __('Delete zone :name?', ['name' => $z->name])]]).'</div>'
                    : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('parent_id', __('Parent zone'), Zone::treeOptions()),
            Filter::select('is_active', __('Status'), ['1' => __('Active'), '0' => __('Inactive')]),
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
