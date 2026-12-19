<?php

namespace App\Modules\Support\DataTables;

use App\Models\User;
use App\Modules\Network\Models\Zone;
use App\Modules\Support\Models\Outage;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<Outage>
 */
class OutageDataTable extends DataTable
{
    public function title(): string
    {
        return __('Outages');
    }

    public function query(Request $request): Builder
    {
        return Outage::query()->with(['zones:id,name,name_bn', 'creator:id,name']);
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('title', __('Outage'))->searchable(fn (Builder $q, string $term) => $q->where('title', 'like', "%{$term}%")->orWhere('message', 'like', "%{$term}%"))->orderable()
                ->render(fn (Outage $o): string => '<span class="fw-medium">'.e($o->title).'</span><div class="small text-body-secondary text-cap">'.e($o->message).'</div>')
                ->exportUsing(fn (Outage $o): string => $o->title.' — '.$o->message),
            Column::make('zones', __('Zones'))->column(null)
                ->render(fn (Outage $o): string => e($o->zones->map(fn (Zone $z): string => $z->localName())->implode(', ')))
                ->exportUsing(fn (Outage $o): string => $o->zones->map(fn (Zone $z): string => $z->name)->implode(', ')),
            Column::make('starts_at', __('Started'))->orderable()->class('text-nowrap')
                ->render(fn (Outage $o): string => e(Format::dateTime($o->starts_at)).($o->expected_end_at && $o->isActive() ? '<div class="small text-body-secondary">'.e(__('Expected fix :time', ['time' => Format::dateTime($o->expected_end_at)])).'</div>' : ''))
                ->exportUsing(fn (Outage $o): string => $o->starts_at->toDateTimeString()),
            Column::make('resolved_at', __('Status'))->orderable()
                ->render(fn (Outage $o): string => $o->isActive()
                    ? Html::badge('failed', __('Ongoing'))
                    : Html::badge('resolved', __('Resolved')).'<div class="small text-body-secondary">'.e(Format::dateTime($o->resolved_at)).'</div>')
                ->exportUsing(fn (Outage $o): string => $o->isActive() ? __('Ongoing') : __('Resolved').' '.$o->resolved_at?->toDateTimeString()),
            Column::make('sms_count', __('SMS sent'))->orderable()->class('text-end')
                ->render(fn (Outage $o): string => e(Format::number($o->sms_count))),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end text-nowrap')
                ->render(fn (Outage $o): string => $o->isActive() && $actor instanceof User && $actor->can('outages.manage')
                    ? '<button type="button" class="btn btn-sm btn-success" data-remote-offcanvas="'.e(route('outages.resolve.form', $o)).'"><i class="bi bi-check2-circle"></i> '.e(__('Service restored')).'</button>'
                    : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('resolved_at', __('Status'), ['ongoing' => __('Ongoing'), 'resolved' => __('Resolved')])
                ->using(fn (Builder $q, mixed $value) => $value === 'ongoing' ? $q->whereNull('resolved_at') : $q->whereNotNull('resolved_at')),
            Filter::dateRange('starts_at', __('Started')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['starts_at', 'desc'];
    }
}
