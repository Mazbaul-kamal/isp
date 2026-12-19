<?php

namespace App\Modules\Billing\DataTables;

use App\Models\User;
use App\Modules\Billing\Models\Payment;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<Payment>
 */
class PaymentDataTable extends DataTable
{
    public function title(): string
    {
        return __('Payments');
    }

    public function query(Request $request): Builder
    {
        return Payment::query()
            ->with(['subscriber:id,code,name,phone,zone_id', 'collector:id,name'])
            ->whereHas('subscriber', fn (Builder $q) => $q->inSelectedZone());
    }

    public function columns(): array
    {
        return [
            Column::make('receipt_no', __('Receipt'))->searchable()->orderable()
                ->render(fn (Payment $p): string => '<span class="fw-medium">'.e((string) $p->receipt_no).'</span><div class="small text-body-secondary">'.e(Format::dateTime($p->collected_at)).'</div>'),
            Column::make('subscriber', __('Subscriber'))->column(null)
                ->searchable(fn (Builder $q, string $s) => $q->whereHas('subscriber', fn (Builder $sub) => $sub
                    ->where(fn (Builder $w) => $w->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))))
                ->render(fn (Payment $p): string => $p->subscriber
                    ? '<a href="'.e(route('subscribers.show', $p->subscriber)).'">'.e($p->subscriber->name).'</a><div class="small text-body-secondary">'.e((string) $p->subscriber->code).'</div>'
                    : '—')
                ->exportUsing(fn (Payment $p): string => trim(($p->subscriber->code ?? '').' '.($p->subscriber->name ?? ''))),
            Column::make('amount', __('Amount'))->orderable()->class('text-end')
                ->render(fn (Payment $p): string => '<span class="fw-medium">'.e(Format::money($p->amount)).'</span>')
                ->exportUsing(fn (Payment $p): string => (string) $p->amount),
            Column::make('method', __('Method'))->orderable()
                ->render(fn (Payment $p): string => e(__(Payment::METHODS[$p->method] ?? $p->method)).($p->trx_id ? '<div class="small text-body-secondary"><code>'.e($p->trx_id).'</code></div>' : ''))
                ->exportUsing(fn (Payment $p): string => __(Payment::METHODS[$p->method] ?? $p->method).($p->trx_id ? ' '.$p->trx_id : '')),
            Column::make('trx_id', __('Transaction ID'))->searchable()->hidden(),
            Column::make('collector', __('Received by'))->column(null)
                ->render(fn (Payment $p): string => e($p->collector->name ?? '—'))
                ->exportUsing(fn (Payment $p): string => (string) ($p->collector->name ?? '')),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (Payment $p): string => Html::badge($p->status, __(Payment::STATUSES[$p->status] ?? $p->status)))
                ->exportUsing(fn (Payment $p): string => __(Payment::STATUSES[$p->status] ?? $p->status)),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(function (Payment $p): string {
                    $items = [];

                    if (in_array($p->status, [Payment::STATUS_VERIFIED, Payment::STATUS_PENDING], true)) {
                        $items[] = ['label' => __('Receipt (A4)'), 'icon' => 'file-earmark-pdf', 'url' => route('payments.receipt', $p)];
                        $items[] = ['label' => __('Receipt (80mm)'), 'icon' => 'printer', 'url' => route('payments.receipt', [$p, 'paper' => 'thermal'])];
                    }

                    $html = Html::actions($items);

                    if ($p->status !== Payment::STATUS_VOID && $p->status !== Payment::STATUS_REJECTED && auth()->user()?->can('payments.void')) {
                        $html = '<div class="d-flex justify-content-end align-items-center gap-1"><button type="button" class="btn btn-sm btn-ghost text-danger" data-remote-offcanvas="'.e(route('payments.void.form', $p)).'"><i class="bi bi-x-circle"></i> '.e(__('Cancel')).'</button>'.$html.'</div>';
                    }

                    return $html;
                }),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('source', __('Taken at'), collect(Payment::SOURCES)->map(fn (string $s): string => __($s))->all()),
            Filter::select('method', __('Method'), collect(Payment::METHODS)->map(fn (string $m): string => __($m))->all()),
            Filter::select('status', __('Status'), collect(Payment::STATUSES)->map(fn (string $s): string => __($s))->all()),
            Filter::select('collected_by', __('Received by'), User::query()->whereIn('id', Payment::query()->select('collected_by')->distinct())->orderBy('name')->pluck('name', 'id')->all()),
            Filter::dateRange('collected_at', __('Date')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['receipt_no', 'desc'];
    }
}
