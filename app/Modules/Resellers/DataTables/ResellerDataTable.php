<?php

namespace App\Modules\Resellers\DataTables;

use App\Models\User;
use App\Modules\Resellers\Models\Reseller;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<Reseller>
 */
class ResellerDataTable extends DataTable
{
    public function title(): string
    {
        return __('Resellers');
    }

    public function query(Request $request): Builder
    {
        return Reseller::query()->withCount([
            'subscribers',
            'subscribers as active_subscribers_count' => fn (Builder $q) => $q->where('status', 'active'),
        ]);
    }

    public function columns(): array
    {
        $actor = auth()->user();
        $can = fn (string $permission): bool => $actor instanceof User && $actor->can($permission);

        return [
            Column::make('code', __('ID'))->searchable()->orderable()
                ->render(fn (Reseller $r): string => '<a class="fw-medium" href="'.e(route('resellers.show', $r)).'">'.e((string) $r->code).'</a>'),
            Column::make('name', __('Reseller'))->orderable()
                ->searchable(fn (Builder $q, string $term) => $q->where('name', 'like', "%{$term}%")->orWhere('company', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
                ->render(fn (Reseller $r): string => '<a href="'.e(route('resellers.show', $r)).'" class="fw-medium text-body">'.e($r->company ?: $r->name).'</a>'
                    .'<div class="small text-body-secondary">'.e($r->company ? $r->name.' · ' : '').e((string) $r->phone).'</div>')
                ->exportUsing(fn (Reseller $r): string => $r->displayName()),
            Column::make('subscribers_count', __('Subscribers'))->orderable()->class('text-end')
                ->render(fn (Reseller $r): string => e(Format::number((int) $r->getAttribute('subscribers_count')))
                    .'<div class="small text-body-secondary">'.e(__(':count active', ['count' => Format::number((int) $r->getAttribute('active_subscribers_count'))])).'</div>')
                ->exportUsing(fn (Reseller $r): string => (string) $r->getAttribute('subscribers_count')),
            Column::make('commission_rate', __('Commission'))->orderable()->class('text-end')
                ->render(fn (Reseller $r): string => e(Format::number((float) $r->commission_rate, fmod((float) $r->commission_rate, 1.0) === 0.0 ? 0 : 2)).'%'),
            Column::make('balance', __('Balance'))->orderable()->class('text-end text-nowrap')
                ->render(fn (Reseller $r): string => '<span class="fw-semibold '.((float) $r->balance < 0 ? 'text-danger' : '').'">'.e(Format::money($r->balance)).'</span>'
                    .((float) $r->credit_limit > 0 ? '<div class="small text-body-secondary">'.e(__('Credit :amount', ['amount' => Format::money($r->credit_limit)])).'</div>' : ''))
                ->exportUsing(fn (Reseller $r): string => (string) $r->balance),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (Reseller $r): string => Html::badge($r->status, __(Reseller::STATUSES[$r->status] ?? $r->status)))
                ->exportUsing(fn (Reseller $r): string => __(Reseller::STATUSES[$r->status] ?? $r->status)),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end text-nowrap')
                ->render(fn (Reseller $r): string => '<div class="d-flex justify-content-end align-items-center gap-1">'
                    .($can('resellers.recharge') ? '<button type="button" class="btn btn-sm btn-white" data-remote-offcanvas="'.e(route('resellers.recharge.form', $r)).'"><i class="bi bi-wallet2"></i> '.e(__('Recharge')).'</button>' : '')
                    .Html::actions(array_values(array_filter([
                        ['label' => __('View'), 'icon' => 'eye', 'url' => route('resellers.show', $r)],
                        $can('resellers.manage') ? ['label' => __('Edit'), 'icon' => 'pencil', 'url' => route('resellers.edit', $r)] : null,
                        $can('resellers.manage') ? ['label' => __('Package prices'), 'icon' => 'tags', 'url' => route('resellers.prices', $r)] : null,
                        $can('resellers.manage') ? ['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('resellers.destroy', $r), 'method' => 'delete', 'confirm' => __('Delete reseller :name? Its logins will be switched off; its subscribers stay.', ['name' => $r->name])] : null,
                    ])))
                    .'</div>'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', __('Status'), collect(Reseller::STATUSES)->map(fn (string $s): string => __($s))->all()),
        ];
    }

    public function defaultOrder(): array
    {
        return ['code', 'asc'];
    }
}
