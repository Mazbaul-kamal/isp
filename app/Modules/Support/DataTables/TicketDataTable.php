<?php

namespace App\Modules\Support\DataTables;

use App\Models\User;
use App\Modules\Network\Models\Zone;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<Ticket>
 */
class TicketDataTable extends DataTable
{
    public function title(): string
    {
        return __('Tickets');
    }

    public function query(Request $request): Builder
    {
        return Ticket::query()->with(['subscriber:id,code,name,name_bn,phone', 'category:id,name,name_bn', 'assignee:id,name', 'zone:id,name,name_bn'])
            ->when(session('zone_id'), function (Builder $q, mixed $zoneId): void {
                $zone = Zone::query()->find($zoneId);
                $q->whereIn('zone_id', $zone ? [$zone->id, ...$zone->descendantIds()] : [0]);
            });
    }

    public function columns(): array
    {
        return [
            Column::make('number', __('Ticket'))->searchable()->orderable()
                ->render(fn (Ticket $t): string => '<a class="fw-medium" href="'.e(route('tickets.show', $t)).'">'.e((string) $t->number).'</a>'
                    .'<div class="small text-body-secondary">'.e(Format::ago($t->created_at)).'</div>'),
            Column::make('subject', __('Subject'))->orderable()
                ->searchable(fn (Builder $q, string $term) => $q->where('subject', 'like', "%{$term}%")
                    ->orWhere('contact_name', 'like', "%{$term}%")
                    ->orWhere('contact_phone', 'like', '%'.Format::toAsciiDigits($term).'%')
                    ->orWhereHas('subscriber', fn (Builder $s) => $s->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")->orWhere('phone', 'like', '%'.Format::toAsciiDigits($term).'%')))
                ->render(fn (Ticket $t): string => '<a class="fw-medium text-reset" href="'.e(route('tickets.show', $t)).'">'.e($t->subject).'</a>'
                    .'<div class="small text-body-secondary">'.e($t->category?->localName() ?? '—').'</div>'),
            Column::make('contact', __('Customer'))->column(null)
                ->render(fn (Ticket $t): string => e($t->contactName())
                    .'<div class="small text-body-secondary">'.e($t->subscriber?->code ? $t->subscriber->code.' · ' : '').e(Format::digits((string) $t->contactPhone())).'</div>')
                ->exportUsing(fn (Ticket $t): string => $t->contactName().' '.$t->contactPhone()),
            Column::make('zone', __('Zone'))->column(null)->hidden()
                ->render(fn (Ticket $t): string => e($t->zone?->localName() ?? '—')),
            Column::make('priority', __('Priority'))->orderable()
                ->render(fn (Ticket $t): string => Html::badge($t->priority, __(Ticket::PRIORITIES[$t->priority] ?? $t->priority)))
                ->exportUsing(fn (Ticket $t): string => __(Ticket::PRIORITIES[$t->priority] ?? $t->priority)),
            Column::make('assigned_to', __('Assigned to'))->orderable()
                ->render(fn (Ticket $t): string => $t->assignee ? e($t->assignee->name) : '<span class="text-body-secondary">'.e(__('Unassigned')).'</span>')
                ->exportUsing(fn (Ticket $t): string => (string) $t->assignee?->name),
            Column::make('sla_due_at', __('SLA'))->orderable()->class('text-nowrap')
                ->render(fn (Ticket $t): string => self::slaLabel($t))
                ->exportUsing(fn (Ticket $t): string => (string) $t->sla_due_at?->toDateTimeString()),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (Ticket $t): string => Html::badge($t->status, __(Ticket::STATUSES[$t->status] ?? $t->status)))
                ->exportUsing(fn (Ticket $t): string => __(Ticket::STATUSES[$t->status] ?? $t->status)),
            Column::make('created_at', __('Opened'))->orderable()->hidden()
                ->render(fn (Ticket $t): string => e(Format::dateTime($t->created_at)))
                ->exportUsing(fn (Ticket $t): string => (string) $t->created_at?->toDateTimeString()),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (Ticket $t): string => '<a class="btn btn-sm btn-ghost" href="'.e(route('tickets.show', $t)).'"><i class="bi bi-chevron-right"></i><span class="visually-hidden">'.e(__('Open')).'</span></a>'),
        ];
    }

    public static function slaLabel(Ticket $ticket): string
    {
        if ($ticket->sla_due_at === null) {
            return '—';
        }

        if (! $ticket->isActive()) {
            return $ticket->missedSla()
                ? '<span class="text-danger small"><i class="bi bi-x-circle me-1"></i>'.e(__('Missed')).'</span>'
                : '<span class="text-success small"><i class="bi bi-check-circle me-1"></i>'.e(__('Met')).'</span>';
        }

        return $ticket->sla_due_at->isPast()
            ? '<span class="text-danger fw-medium"><i class="bi bi-alarm me-1"></i>'.e(__(':time late', ['time' => Format::span($ticket->sla_due_at)])).'</span>'
            : '<span>'.e(Format::dateTime($ticket->sla_due_at)).'</span><div class="small text-body-secondary">'.e(__('in :time', ['time' => Format::span($ticket->sla_due_at)])).'</div>';
    }

    public function filters(): array
    {
        return [
            Filter::select('status', __('Status'), ['active' => __('All unresolved')] + collect(Ticket::STATUSES)->map(fn (string $s): string => __($s))->all())
                ->using(fn (Builder $q, mixed $value) => $value === 'active' ? $q->whereIn('status', Ticket::ACTIVE_STATUSES) : $q->where('status', $value)),
            Filter::select('sla', __('SLA'), ['overdue' => __('Past SLA'), 'missed' => __('Missed SLA (any)')])
                ->using(fn (Builder $q, mixed $value) => $value === 'overdue'
                    ? $q->whereIn('status', Ticket::ACTIVE_STATUSES)->where('sla_due_at', '<', now())
                    : $q->whereNotNull('sla_breached_at')),
            Filter::select('priority', __('Priority'), collect(Ticket::PRIORITIES)->map(fn (string $p): string => __($p))->all()),
            Filter::select('category_id', __('Category'), TicketCategory::query()->orderBy('sort_order')->orderBy('name')->get()->mapWithKeys(fn (TicketCategory $c) => [$c->id => $c->localName()])->all()),
            Filter::select('assigned_to', __('Assigned to'), ['none' => __('Unassigned')] + User::query()->whereIn('id', Ticket::query()->select('assigned_to')->whereNotNull('assigned_to')->distinct())->orderBy('name')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, mixed $value) => $value === 'none' ? $q->whereNull('assigned_to') : $q->where('assigned_to', $value)),
            Filter::select('channel', __('Channel'), collect(Ticket::CHANNELS)->map(fn (string $c): string => __($c))->all()),
            Filter::dateRange('created_at', __('Opened')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['number', 'desc'];
    }

    /**
     * Counters for the page header.
     *
     * @return array{open: int, unassigned: int, overdue: int, resolved_today: int}
     */
    public static function stats(): array
    {
        $row = Ticket::query()->toBase()->whereNull('deleted_at')
            ->selectRaw('sum(case when status in (?, ?, ?, ?) then 1 else 0 end) as open', Ticket::ACTIVE_STATUSES)
            ->selectRaw('sum(case when status in (?, ?, ?, ?) and assigned_to is null then 1 else 0 end) as unassigned', Ticket::ACTIVE_STATUSES)
            ->selectRaw('sum(case when status in (?, ?, ?, ?) and sla_due_at < ? then 1 else 0 end) as overdue', [...Ticket::ACTIVE_STATUSES, now()])
            ->selectRaw('sum(case when resolved_at >= ? then 1 else 0 end) as resolved_today', [today()])
            ->first();

        return [
            'open' => (int) ($row->open ?? 0),
            'unassigned' => (int) ($row->unassigned ?? 0),
            'overdue' => (int) ($row->overdue ?? 0),
            'resolved_today' => (int) ($row->resolved_today ?? 0),
        ];
    }
}
