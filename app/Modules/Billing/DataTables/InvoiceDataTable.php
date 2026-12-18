<?php

namespace App\Modules\Billing\DataTables;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * @extends DataTable<Invoice>
 */
class InvoiceDataTable extends DataTable
{
    public function title(): string
    {
        return __('Invoices');
    }

    public function query(Request $request): Builder
    {
        return Invoice::query()
            ->with('subscriber:id,code,name,phone,zone_id')
            ->whereHas('subscriber', fn (Builder $q) => $q->inSelectedZone());
    }

    public function columns(): array
    {
        return [
            Column::make('number', __('Invoice'))->searchable()->orderable()
                ->render(fn (Invoice $i): string => '<a href="'.e(route('invoices.show', $i)).'" class="fw-medium">'.e($i->number).'</a>'
                    .'<div class="small text-body-secondary">'.e(Format::date($i->created_at)).'</div>'),
            Column::make('subscriber', __('Subscriber'))->column(null)
                ->searchable(fn (Builder $q, string $s) => $q->whereHas('subscriber', fn (Builder $sub) => $sub
                    ->where(fn (Builder $w) => $w->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))))
                ->render(fn (Invoice $i): string => $i->subscriber
                    ? '<a href="'.e(route('subscribers.show', $i->subscriber)).'">'.e($i->subscriber->name).'</a><div class="small text-body-secondary">'.e((string) $i->subscriber->code).'</div>'
                    : '—')
                ->exportUsing(fn (Invoice $i): string => trim(($i->subscriber->code ?? '').' '.($i->subscriber->name ?? ''))),
            Column::make('period_from', __('Period'))->orderable()
                ->render(fn (Invoice $i): string => '<span class="small">'.e($i->periodLabel()).'</span>')
                ->exportUsing(fn (Invoice $i): string => $i->periodLabel()),
            Column::make('total', __('Amount'))->orderable()->class('text-end')
                ->render(fn (Invoice $i): string => e(Format::money($i->total)))
                ->exportUsing(fn (Invoice $i): string => (string) $i->total),
            Column::make('due', __('Due'))->orderable()->class('text-end')
                ->render(fn (Invoice $i): string => (float) $i->due > 0 ? '<span class="fw-medium text-danger">'.e(Format::money($i->due)).'</span>' : '<span class="text-body-secondary">'.e(Format::money(0)).'</span>')
                ->exportUsing(fn (Invoice $i): string => (string) $i->due),
            Column::make('due_date', __('Due date'))->orderable()
                ->render(fn (Invoice $i): string => '<span class="'.($i->isOverdue() ? 'text-danger fw-medium' : '').'">'.e(Format::date($i->due_date)).'</span>')
                ->exportUsing(fn (Invoice $i): string => Format::date($i->due_date)),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (Invoice $i): string => Html::badge($i->status, __(Invoice::STATUSES[$i->status] ?? $i->status)))
                ->exportUsing(fn (Invoice $i): string => __(Invoice::STATUSES[$i->status] ?? $i->status)),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (Invoice $i): string => Html::actions([
                    ['label' => __('View'), 'icon' => 'eye', 'url' => route('invoices.show', $i)],
                    ['label' => __('Download PDF'), 'icon' => 'file-earmark-pdf', 'url' => route('invoices.pdf', $i)],
                ])),
        ];
    }

    public function filters(): array
    {
        $months = collect(range(0, 11))->mapWithKeys(function (int $i): array {
            $month = Carbon::today()->startOfMonth()->subMonthsNoOverflow($i);

            return [$month->toDateString() => $month->locale(app()->getLocale())->translatedFormat('F Y')];
        })->all();

        return [
            Filter::select('status', __('Status'), [
                'open' => __('Unpaid or partly paid'),
                'overdue' => __('Overdue'),
                ...collect(Invoice::STATUSES)->map(fn (string $s): string => __($s))->all(),
            ])->using(fn (Builder $q, mixed $value) => match ($value) {
                'open' => $q->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL]),
                'overdue' => $q->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])->whereDate('due_date', '<', Carbon::today()),
                default => $q->where('status', $value),
            }),
            Filter::select('billing_month', __('Month'), $months)
                ->using(fn (Builder $q, mixed $value) => $q->whereDate('billing_month', (string) $value)),
            Filter::select('zone_id', __('Zone'), Zone::treeOptions())
                ->using(function (Builder $q, mixed $value): void {
                    $zone = Zone::query()->find($value);
                    $ids = $zone ? [$zone->id, ...$zone->descendantIds()] : [0];
                    $q->whereHas('subscriber', fn (Builder $s) => $s->whereIn('zone_id', $ids));
                }),
            Filter::dateRange('due_date', __('Due date')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['number', 'desc'];
    }

    /**
     * @return array{billed: float, collected: float, due: float, overdue: int}
     */
    public static function stats(): array
    {
        $month = Carbon::today()->startOfMonth();
        $base = fn () => Invoice::query()->where('status', '!=', Invoice::STATUS_VOID)
            ->whereHas('subscriber', fn (Builder $q) => $q->inSelectedZone());

        return [
            'billed' => (float) $base()->whereDate('billing_month', $month)->sum('total'),
            'collected' => (float) $base()->whereDate('billing_month', $month)->sum('paid'),
            'due' => (float) $base()->open()->sum('due'),
            'overdue' => Subscriber::query()->inSelectedZone()->whereHas('invoices', fn (Builder $q) => $q->overdue())->count(),
        ];
    }
}
