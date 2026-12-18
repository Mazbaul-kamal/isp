<?php

namespace App\Modules\Subscribers\DataTables;

use App\Modules\Network\Models\Router;
use App\Modules\Subscribers\Models\NetworkSyncLog;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<NetworkSyncLog>
 */
class NetworkSyncLogDataTable extends DataTable
{
    public function title(): string
    {
        return __('Router Sync Log');
    }

    public function query(Request $request): Builder
    {
        return NetworkSyncLog::query()->with(['router:id,name', 'subscriber:id,code,name']);
    }

    public function columns(): array
    {
        return [
            Column::make('created_at', __('Time'))->orderable()
                ->render(fn (NetworkSyncLog $l): string => e(Format::dateTime($l->created_at)).'<div class="small text-body-secondary">'.e(Format::ago($l->updated_at)).'</div>'),
            Column::make('subscriber', __('Subscriber'))->column(null)
                ->searchable(fn (Builder $q, string $s) => $q->whereHas('subscriber', fn (Builder $sub) => $sub->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")->orWhere('pppoe_username', 'like', "%{$s}%")))
                ->render(fn (NetworkSyncLog $l): string => $l->subscriber
                    ? '<a href="'.e(route('subscribers.show', $l->subscriber)).'">'.e($l->subscriber->code).'</a> '.e($l->subscriber->name)
                    : e((string) ($l->payload['username'] ?? '—')))
                ->exportUsing(fn (NetworkSyncLog $l): string => (string) ($l->subscriber->name ?? $l->payload['username'] ?? '')),
            Column::make('router', __('Router'))->column(null)->render(fn (NetworkSyncLog $l): string => e($l->router->name ?? '—')),
            Column::make('action', __('Action'))->orderable()
                ->render(fn (NetworkSyncLog $l): string => e(__(NetworkSyncLog::ACTIONS[$l->action] ?? $l->action))),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (NetworkSyncLog $l): string => Html::badge(match ($l->status) {
                    'success' => 'active', 'failed' => 'failed', default => 'pending',
                }, __(ucfirst($l->status))).($l->attempts > 1 ? ' <span class="small text-body-secondary">×'.e(Format::number($l->attempts)).'</span>' : ''))
                ->exportUsing(fn (NetworkSyncLog $l): string => __(ucfirst($l->status))),
            Column::make('error', __('Error'))->searchable()
                ->render(fn (NetworkSyncLog $l): string => $l->error ? '<div class="small text-danger text-truncate text-cap" title="'.e($l->error).'">'.e($l->error).'</div>' : '—')
                ->exportUsing(fn (NetworkSyncLog $l): string => (string) $l->error),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (NetworkSyncLog $l): string => $l->status === 'failed'
                    ? Html::actions([['label' => __('Retry'), 'icon' => 'arrow-clockwise', 'url' => route('sync-logs.retry', $l), 'method' => 'post']])
                    : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', __('Status'), ['failed' => __('Failed'), 'retrying' => __('Retrying'), 'pending' => __('Pending'), 'success' => __('Success')]),
            Filter::select('action', __('Action'), collect(NetworkSyncLog::ACTIONS)->map(fn (string $a): string => __($a))->all()),
            Filter::select('router_id', __('Router'), Router::query()->orderBy('name')->pluck('name', 'id')->all()),
            Filter::dateRange('created_at', __('Time')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['created_at', 'desc'];
    }
}
