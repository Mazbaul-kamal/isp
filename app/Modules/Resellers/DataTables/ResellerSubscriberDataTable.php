<?php

namespace App\Modules\Resellers\DataTables;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The reseller panel's subscriber list: only the reseller's own customers.
 *
 * @extends DataTable<Subscriber>
 */
class ResellerSubscriberDataTable extends DataTable
{
    private ?Reseller $reseller = null;

    public function forReseller(Reseller $reseller): static
    {
        $this->reseller = $reseller;

        return $this;
    }

    public function title(): string
    {
        return __('My Subscribers');
    }

    public function query(Request $request): Builder
    {
        return Subscriber::query()
            ->where('reseller_id', $this->reseller->id ?? 0)
            ->with(['zone:id,name,name_bn', 'package:id,name,name_bn,download_mbps,upload_mbps,price'])
            ->withSum(['invoices as due_total' => fn (Builder $q) => $q->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])], 'due');
    }

    public function columns(): array
    {
        return [
            Column::make('code', __('ID'))->searchable()->orderable()
                ->render(fn (Subscriber $s): string => '<a class="fw-medium" href="'.e(route('reseller.subscribers.show', $s)).'">'.e($s->code).'</a>'),
            Column::make('name', __('Subscriber'))->orderable()
                ->searchable(fn (Builder $q, string $term) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', '%'.Format::toAsciiDigits($term).'%')
                    ->orWhere('pppoe_username', 'like', "%{$term}%"))
                ->render(fn (Subscriber $s): string => '<a class="fw-medium text-reset" href="'.e(route('reseller.subscribers.show', $s)).'">'.e($s->name).'</a>'
                    .'<div class="small text-body-secondary">'.e(Format::digits($s->phone ?? '—')).'</div>')
                ->exportUsing(fn (Subscriber $s): string => $s->name),
            Column::make('phone', __('Mobile'))->hidden()->exportUsing(fn (Subscriber $s): ?string => $s->phone),
            Column::make('package', __('Package'))->column(null)
                ->render(fn (Subscriber $s): string => $s->package
                    ? e($s->package->localName()).'<div class="small text-body-secondary">'.e($s->package->speedLabel()).'</div>'
                    : '—')
                ->exportUsing(fn (Subscriber $s): string => (string) $s->package?->name),
            Column::make('pppoe_username', __('PPPoE username'))->searchable()->orderable()
                ->render(fn (Subscriber $s): string => $s->pppoe_username ? '<code>'.e($s->pppoe_username).'</code>' : '—'),
            Column::make('expires_at', __('Expires'))->orderable()
                ->render(fn (Subscriber $s): string => $s->expires_at
                    ? '<span class="'.($s->expires_at->isPast() ? 'text-danger' : '').'">'.e(Format::date($s->expires_at)).'</span>'
                    : '—')
                ->exportUsing(fn (Subscriber $s): string => (string) $s->expires_at?->toDateString()),
            Column::make('due_total', __('Due'))->column(null)->class('text-end text-nowrap')
                ->render(fn (Subscriber $s): string => (float) $s->getAttribute('due_total') > 0
                    ? '<span class="fw-semibold text-danger">'.e(Format::money((float) $s->getAttribute('due_total'))).'</span>'
                    : '<span class="text-body-secondary">—</span>')
                ->exportUsing(fn (Subscriber $s): string => (string) ((float) $s->getAttribute('due_total'))),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (Subscriber $s): string => Html::badge($s->status))
                ->exportUsing(fn (Subscriber $s): string => __(Subscriber::STATUSES[$s->status] ?? $s->status)),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end text-nowrap')
                ->render(fn (Subscriber $s): string => ((float) $s->getAttribute('due_total') > 0
                    ? '<button type="button" class="btn btn-sm btn-primary" data-remote-offcanvas="'.e(route('reseller.subscribers.renew.form', $s)).'"><i class="bi bi-arrow-repeat"></i> '.e(__('Renew')).'</button> '
                    : '')
                    .'<a class="btn btn-sm btn-ghost" href="'.e(route('reseller.subscribers.show', $s)).'"><i class="bi bi-chevron-right"></i><span class="visually-hidden">'.e(__('Open')).'</span></a>'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', __('Status'), collect(Subscriber::STATUSES)->map(fn (string $s): string => __($s))->all()),
            Filter::select('due', __('Bill'), ['due' => __('Has due'), 'clear' => __('No due')])
                ->using(fn (Builder $q, mixed $value) => $value === 'due'
                    ? $q->whereHas('invoices', fn (Builder $i) => $i->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL]))
                    : $q->whereDoesntHave('invoices', fn (Builder $i) => $i->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL]))),
            Filter::dateRange('expires_at', __('Expires')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['code', 'desc'];
    }
}
