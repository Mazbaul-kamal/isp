<?php

namespace App\Modules\Billing\DataTables;

use App\Models\User;
use App\Modules\Billing\Models\CollectorSubmission;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<CollectorSubmission>
 */
class SubmissionDataTable extends DataTable
{
    public function title(): string
    {
        return __('Cash Submissions');
    }

    public function query(Request $request): Builder
    {
        return CollectorSubmission::query()->with(['collector:id,name', 'receiver:id,name']);
    }

    public function columns(): array
    {
        return [
            Column::make('number', __('Submission'))->searchable()->orderable()
                ->render(fn (CollectorSubmission $s): string => '<a href="'.e(route('submissions.show', $s)).'" class="fw-medium">'.e((string) $s->number).'</a>'
                    .'<div class="small text-body-secondary">'.e(Format::dateTime($s->created_at)).'</div>'),
            Column::make('collector', __('Collector'))->column(null)
                ->searchable(fn (Builder $q, string $term) => $q->whereHas('collector', fn (Builder $c) => $c->where('name', 'like', "%{$term}%")))
                ->render(fn (CollectorSubmission $s): string => e($s->collector->name ?? '—'))
                ->exportUsing(fn (CollectorSubmission $s): string => (string) ($s->collector->name ?? '')),
            Column::make('payments_count', __('Payments'))->orderable()->class('text-end')
                ->render(fn (CollectorSubmission $s): string => e(Format::number($s->payments_count))),
            Column::make('amount', __('Amount'))->orderable()->class('text-end text-nowrap')
                ->render(fn (CollectorSubmission $s): string => '<span class="fw-medium">'.e(Format::money($s->amount)).'</span>')
                ->exportUsing(fn (CollectorSubmission $s): string => (string) $s->amount),
            Column::make('received_amount', __('Received'))->orderable()->class('text-end text-nowrap')
                ->render(function (CollectorSubmission $s): string {
                    if ($s->received_amount === null) {
                        return '—';
                    }

                    $diff = $s->difference();

                    return e(Format::money($s->received_amount)).($diff != 0.0
                        ? '<div class="small '.($diff < 0 ? 'text-danger' : 'text-success').'">'.e($diff < 0 ? __('Short :amount', ['amount' => Format::money(abs($diff))]) : __('Extra :amount', ['amount' => Format::money($diff)])).'</div>'
                        : '');
                })
                ->exportUsing(fn (CollectorSubmission $s): string => (string) $s->received_amount),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (CollectorSubmission $s): string => Html::badge($s->isPending() ? 'pending' : 'verified', __(CollectorSubmission::STATUSES[$s->status] ?? $s->status))
                    .($s->receiver ? '<div class="small text-body-secondary">'.e($s->receiver->name).'</div>' : ''))
                ->exportUsing(fn (CollectorSubmission $s): string => __(CollectorSubmission::STATUSES[$s->status] ?? $s->status)),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end text-nowrap')
                ->render(fn (CollectorSubmission $s): string => $s->isPending()
                    ? '<button type="button" class="btn btn-sm btn-success" data-remote-offcanvas="'.e(route('submissions.receive.form', $s)).'"><i class="bi bi-check-lg"></i> '.e(__('Receive')).'</button>'
                    : '<a href="'.e(route('submissions.show', $s)).'" class="btn btn-sm btn-white">'.e(__('View')).'</a>'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', __('Status'), collect(CollectorSubmission::STATUSES)->map(fn (string $s): string => __($s))->all()),
            Filter::select('collector_id', __('Collector'), User::query()->whereIn('id', CollectorSubmission::query()->select('collector_id')->distinct())->orderBy('name')->pluck('name', 'id')->all()),
            Filter::dateRange('created_at', __('Date')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['number', 'desc'];
    }
}
