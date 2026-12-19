<?php

namespace App\Modules\Billing\DataTables;

use App\Modules\Billing\Gateways\PaymentGatewayManager;
use App\Modules\Billing\Models\Payment;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * bKash / Nagad / Rocket / bank payments waiting for a person to confirm them.
 *
 * @extends DataTable<Payment>
 */
class PendingPaymentDataTable extends DataTable
{
    public function __construct(private PaymentGatewayManager $gateways) {}

    public function title(): string
    {
        return __('Verify Payments');
    }

    public function query(Request $request): Builder
    {
        return Payment::query()->where('status', Payment::STATUS_PENDING)
            ->with(['subscriber:id,code,name,phone,zone_id', 'collector:id,name'])
            ->whereHas('subscriber', fn (Builder $q) => $q->inSelectedZone());
    }

    public function columns(): array
    {
        return [
            Column::make('collected_at', __('Received at'))->orderable()
                ->render(fn (Payment $p): string => e(Format::dateTime($p->collected_at)).'<div class="small text-body-secondary">'.e(Format::ago($p->collected_at)).'</div>'),
            Column::make('subscriber', __('Subscriber'))->column(null)
                ->searchable(fn (Builder $q, string $s) => $q->whereHas('subscriber', fn (Builder $sub) => $sub
                    ->where(fn (Builder $w) => $w->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))))
                ->render(fn (Payment $p): string => $p->subscriber
                    ? '<a href="'.e(route('subscribers.show', $p->subscriber)).'">'.e($p->subscriber->name).'</a><div class="small text-body-secondary">'.e((string) $p->subscriber->code).'</div>'
                    : '—')
                ->exportUsing(fn (Payment $p): string => trim(($p->subscriber->code ?? '').' '.($p->subscriber->name ?? ''))),
            Column::make('amount', __('Amount'))->orderable()->class('text-end text-nowrap')
                ->render(fn (Payment $p): string => '<span class="fw-semibold">'.e(Format::money($p->amount)).'</span>')
                ->exportUsing(fn (Payment $p): string => (string) $p->amount),
            Column::make('trx_id', __('Transaction'))->searchable()
                ->render(fn (Payment $p): string => '<div>'.e(__(Payment::METHODS[$p->method] ?? $p->method)).' · <code class="user-select-all">'.e((string) $p->trx_id).'</code></div>'
                    .'<div class="small text-body-secondary">'.e(__('From')).' '.e($p->sender_number ? Format::digits($p->sender_number) : '—').'</div>')
                ->exportUsing(fn (Payment $p): string => __(Payment::METHODS[$p->method] ?? $p->method).' '.$p->trx_id.' '.$p->sender_number),
            Column::make('collector', __('Taken by'))->column(null)
                ->render(fn (Payment $p): string => e($p->collector->name ?? '—').'<div class="small text-body-secondary">'.e(__(Payment::SOURCES[$p->source] ?? $p->source)).'</div>')
                ->exportUsing(fn (Payment $p): string => (string) ($p->collector->name ?? '')),
            Column::make('check', __('How to check'))->column(null)->notExportable()
                ->render(fn (Payment $p): string => '<div class="small text-body-secondary text-cap">'.e($this->gateways->gateway($p->gateway)->check($p)->message).'</div>'),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end text-nowrap')
                ->render(fn (Payment $p): string => '<form method="POST" action="'.e(route('payments.verify', $p)).'" class="d-inline">'
                    .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                    .'<button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> '.e(__('Verify')).'</button></form> '
                    .'<button type="button" class="btn btn-sm btn-white text-danger" data-remote-offcanvas="'.e(route('payments.reject.form', $p)).'"><i class="bi bi-x-lg"></i> '.e(__('Reject')).'</button>'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('method', __('Method'), collect(Payment::METHODS)->except(Payment::INSTANT_METHODS)->map(fn (string $m): string => __($m))->all()),
            Filter::select('source', __('Taken at'), collect(Payment::SOURCES)->map(fn (string $s): string => __($s))->all()),
        ];
    }

    public function defaultOrder(): array
    {
        return ['collected_at', 'asc'];
    }
}
