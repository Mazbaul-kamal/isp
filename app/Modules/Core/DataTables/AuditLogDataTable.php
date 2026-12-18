<?php

namespace App\Modules\Core\DataTables;

use App\Models\User;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * @extends DataTable<Activity>
 */
class AuditLogDataTable extends DataTable
{
    public function title(): string
    {
        return __('Audit Log');
    }

    public function query(Request $request): Builder
    {
        return Activity::query()->with('causer');
    }

    public function columns(): array
    {
        return [
            Column::make('created_at', __('Time'))->orderable()
                ->render(fn (Activity $a): string => '<span class="text-nowrap">'.e(Format::dateTime($a->created_at)).'</span>')
                ->exportUsing(fn (Activity $a): string => (string) $a->created_at?->format('Y-m-d H:i:s')),
            Column::make('causer', __('User'))->column(null)
                ->searchable(fn (Builder $q, string $s) => $q->whereHasMorph('causer', [User::class], fn (Builder $u) => $u->where('name', 'like', "%{$s}%")))
                ->render(fn (Activity $a): string => e(data_get($a->causer, 'name') ?? __('System')))
                ->exportUsing(fn (Activity $a): string => data_get($a->causer, 'name') ?? 'System'),
            Column::make('log_name', __('Area'))->searchable()->orderable()
                ->render(fn (Activity $a): string => '<span class="badge text-bg-light border">'.e(__(Str::headline((string) $a->log_name))).'</span>'),
            Column::make('event', __('Event'))->searchable()->orderable()
                ->render(fn (Activity $a): string => e(__(Str::headline((string) $a->event)))),
            Column::make('description', __('Description'))->searchable()
                ->render(fn (Activity $a): string => e(__($a->description))
                    .($a->subject_type ? '<div class="small text-body-secondary">'.e(class_basename($a->subject_type)).' #'.e((string) $a->subject_id).'</div>' : '')),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (Activity $a): string => ($a->attribute_changes?->isNotEmpty() || $a->properties?->isNotEmpty())
                    ? '<button type="button" class="btn btn-sm btn-ghost" data-remote-modal="'.e(route('audit.show', $a)).'"><i class="bi bi-eye me-1"></i>'.e(__('Details')).'</button>'
                    : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('log_name', __('Area'), Activity::query()->distinct()->whereNotNull('log_name')->orderBy('log_name')->pluck('log_name', 'log_name')->map(fn (string $l): string => __(Str::headline($l)))->all()),
            Filter::select('causer_id', __('User'), User::withTrashed()->orderBy('name')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, mixed $v) => $q->where('causer_type', (new User)->getMorphClass())->where('causer_id', $v)),
            Filter::dateRange('created_at', __('Date')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['created_at', 'desc'];
    }
}
