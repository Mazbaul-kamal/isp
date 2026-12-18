<?php

namespace App\Modules\Network\DataTables;

use App\Models\User;
use App\Modules\Network\Models\Router;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<Router>
 */
class RouterDataTable extends DataTable
{
    public function title(): string
    {
        return __('Routers');
    }

    public function query(Request $request): Builder
    {
        return Router::query()->with('zone:id,name,name_bn')->withCount('ipPools');
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('name', __('Router'))->searchable()->orderable()
                ->render(fn (Router $r): string => '<a class="fw-medium text-reset" href="'.e(route('routers.show', $r)).'">'.e($r->name).'</a>'
                    .'<div class="small text-body-secondary">'.e(__(Router::DRIVERS[$r->driver] ?? $r->driver)).'</div>')
                ->exportUsing(fn (Router $r): string => $r->name),
            Column::make('host', __('IP address / host'))->searchable()->orderable()
                ->render(fn (Router $r): string => '<code>'.e($r->host).':'.e((string) $r->api_port).'</code>')
                ->exportUsing(fn (Router $r): string => $r->host.':'.$r->api_port),
            Column::make('zone', __('Zone'))->column(null)
                ->render(fn (Router $r): string => e($r->zone?->localName() ?? '—')),
            Column::make('identity', __('Identity / version'))->searchable()
                ->render(fn (Router $r): string => e($r->identity ?? '—').'<div class="small text-body-secondary">'.e($r->version ?? '').'</div>')
                ->exportUsing(fn (Router $r): string => trim(($r->identity ?? '').' '.($r->version ?? ''))),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (Router $r): string => Html::badge($r->is_active ? $r->status : 'inactive')
                    .($r->last_error ? '<div class="small text-danger text-truncate mt-1 text-cap" title="'.e($r->last_error).'">'.e($r->last_error).'</div>' : ''))
                ->exportUsing(fn (Router $r): string => $r->status),
            Column::make('last_seen_at', __('Last seen'))->orderable()
                ->render(fn (Router $r): string => $r->last_seen_at ? e(Format::ago($r->last_seen_at)) : '<span class="text-body-tertiary">'.e(__('Never')).'</span>')
                ->exportUsing(fn (Router $r): string => (string) $r->last_seen_at?->format('Y-m-d H:i')),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(function (Router $r) use ($actor): string {
                    $items = [['label' => __('Open'), 'icon' => 'box-arrow-up-right', 'url' => route('routers.show', $r)]];

                    if ($actor instanceof User && $actor->can('routers.manage')) {
                        $items[] = ['label' => __('Test connection'), 'icon' => 'plug', 'url' => route('routers.test', $r), 'method' => 'post'];
                        $items[] = ['label' => __('Edit'), 'icon' => 'pencil', 'url' => route('routers.edit', $r)];
                        $items[] = ['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('routers.destroy', $r), 'method' => 'delete', 'confirm' => __('Delete router :name? Subscribers on it will need another router.', ['name' => $r->name])];
                    }

                    return Html::actions($items);
                }),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', __('Status'), ['online' => __('Online'), 'offline' => __('Offline'), 'unknown' => __('Not checked')]),
            Filter::select('driver', __('Type'), collect(Router::DRIVERS)->map(fn (string $t): string => __($t))->all()),
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
