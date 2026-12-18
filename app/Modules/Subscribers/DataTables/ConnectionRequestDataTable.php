<?php

namespace App\Modules\Subscribers\DataTables;

use App\Models\User;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<ConnectionRequest>
 */
class ConnectionRequestDataTable extends DataTable
{
    public const STAGE_TONES = ['request' => 'open', 'survey' => 'in_progress', 'installation' => 'in_progress', 'charge' => 'pending', 'done' => 'resolved', 'cancelled' => 'closed'];

    public function title(): string
    {
        return __('New Connections');
    }

    public function query(Request $request): Builder
    {
        $query = ConnectionRequest::query()->with(['zone:id,name,name_bn', 'package:id,name,name_bn', 'technician:id,name']);
        $zoneId = session('zone_id');

        if ($zoneId && ($zone = Zone::query()->find($zoneId))) {
            $query->whereIn('zone_id', [$zone->id, ...$zone->descendantIds()]);
        }

        return $query;
    }

    public static function stageBadge(ConnectionRequest $request): string
    {
        $label = $request->stage === ConnectionRequest::CANCELLED ? __('Cancelled') : __(ConnectionRequest::STAGES[$request->stage] ?? $request->stage);

        return Html::badge(self::STAGE_TONES[$request->stage] ?? 'pending', $label);
    }

    public function columns(): array
    {
        return [
            Column::make('number', __('No.'))->searchable()->orderable()
                ->render(fn (ConnectionRequest $r): string => '<a class="fw-medium" href="'.e(route('connections.show', $r)).'">'.e($r->number).'</a>'),
            Column::make('name', __('Applicant'))->orderable()
                ->searchable(fn (Builder $q, string $s) => $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', '%'.Format::toAsciiDigits($s).'%'))
                ->render(fn (ConnectionRequest $r): string => '<span class="fw-medium">'.e($r->name).'</span><div class="small text-body-secondary">'.e(Format::digits($r->phone)).'</div>')
                ->exportUsing(fn (ConnectionRequest $r): string => $r->name.' '.$r->phone),
            Column::make('zone', __('Zone'))->column(null)->render(fn (ConnectionRequest $r): string => e($r->zone?->localName() ?? '—')),
            Column::make('package', __('Package'))->column(null)->render(fn (ConnectionRequest $r): string => e($r->package?->localName() ?? '—')),
            Column::make('technician', __('Technician'))->column(null)
                ->render(fn (ConnectionRequest $r): string => e($r->technician->name ?? '—').($r->scheduled_at ? '<div class="small text-body-secondary">'.e(Format::dateTime($r->scheduled_at)).'</div>' : '')),
            Column::make('stage', __('Stage'))->orderable()
                ->render(fn (ConnectionRequest $r): string => self::stageBadge($r))
                ->exportUsing(fn (ConnectionRequest $r): string => $r->stage === ConnectionRequest::CANCELLED ? __('Cancelled') : __(ConnectionRequest::STAGES[$r->stage] ?? $r->stage)),
            Column::make('created_at', __('Received'))->orderable()
                ->render(fn (ConnectionRequest $r): string => e(Format::date($r->created_at))),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (ConnectionRequest $r): string => '<a class="btn btn-sm btn-ghost" href="'.e(route('connections.show', $r)).'"><i class="bi bi-chevron-right"></i><span class="visually-hidden">'.e(__('Open')).'</span></a>'),
        ];
    }

    public function filters(): array
    {
        $stages = collect(ConnectionRequest::STAGES)->map(fn (string $s): string => __($s))->put(ConnectionRequest::CANCELLED, __('Cancelled'));

        return [
            Filter::select('stage', __('Stage'), ['open' => __('Open'), ...$stages->all()])
                ->using(fn (Builder $q, mixed $v) => $v === 'open' ? $q->whereNotIn('stage', ['done', ConnectionRequest::CANCELLED]) : $q->where('stage', $v)),
            Filter::select('technician_id', __('Technician'), User::query()->role('Technician')->orderBy('name')->pluck('name', 'id')->all()),
            Filter::dateRange('created_at', __('Received')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['created_at', 'desc'];
    }
}
