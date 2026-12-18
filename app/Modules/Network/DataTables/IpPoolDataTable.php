<?php

namespace App\Modules\Network\DataTables;

use App\Models\User;
use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\Router;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<IpPool>
 */
class IpPoolDataTable extends DataTable
{
    public function title(): string
    {
        return __('IP Pools');
    }

    public function query(Request $request): Builder
    {
        return IpPool::query()->with('router:id,name');
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('name', __('Pool'))->searchable()->orderable()
                ->render(fn (IpPool $p): string => '<span class="fw-medium">'.e($p->name).'</span><div class="small text-body-secondary">'.e(__(IpPool::TYPES[$p->type] ?? $p->type)).'</div>')
                ->exportUsing(fn (IpPool $p): string => $p->name),
            Column::make('router', __('Router'))->column(null)
                ->render(fn (IpPool $p): string => e($p->router->name ?? '—')),
            Column::make('range_start', __('Range'))->searchable()
                ->render(fn (IpPool $p): string => '<code>'.e($p->range_start).' – '.e($p->range_end).'</code>')
                ->exportUsing(fn (IpPool $p): string => $p->range_start.' - '.$p->range_end),
            Column::make('size', __('Addresses'))->column(null)
                ->render(fn (IpPool $p): string => e(Format::number($p->size()))),
            Column::make('static_ip_charge', __('Static IP charge'))->orderable()->class('text-end')
                ->render(fn (IpPool $p): string => (float) $p->static_ip_charge > 0 ? e(bdt($p->static_ip_charge)) : '—')
                ->exportUsing(fn (IpPool $p): string => (string) $p->static_ip_charge),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (IpPool $p): string => $actor instanceof User && $actor->can('routers.manage')
                    ? '<div class="d-flex justify-content-end gap-1"><button type="button" class="btn btn-sm btn-ghost" data-remote-offcanvas="'.e(route('pools.edit', $p)).'"><i class="bi bi-pencil"></i><span class="visually-hidden">'.e(__('Edit')).'</span></button>'
                        .Html::actions([['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('pools.destroy', $p), 'method' => 'delete', 'confirm' => __('Delete pool :name?', ['name' => $p->name])]]).'</div>'
                    : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('router_id', __('Router'), Router::query()->orderBy('name')->pluck('name', 'id')->all()),
            Filter::select('type', __('Type'), collect(IpPool::TYPES)->map(fn (string $t): string => __($t))->all()),
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
