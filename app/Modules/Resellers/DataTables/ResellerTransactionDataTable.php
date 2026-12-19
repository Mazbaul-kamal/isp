<?php

namespace App\Modules\Resellers\DataTables;

use App\Modules\Resellers\Models\Reseller;
use App\Modules\Resellers\Models\ResellerTransaction;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * A reseller's statement: every balance change with the running balance.
 *
 * @extends DataTable<ResellerTransaction>
 */
class ResellerTransactionDataTable extends DataTable
{
    private ?Reseller $reseller = null;

    public function forReseller(Reseller $reseller): static
    {
        $this->reseller = $reseller;

        return $this;
    }

    public function title(): string
    {
        return __('Statement').($this->reseller ? ' · '.$this->reseller->displayName() : '');
    }

    public function query(Request $request): Builder
    {
        return ResellerTransaction::query()->with(['user:id,name'])
            ->where('reseller_id', $this->reseller->id ?? 0);
    }

    public function columns(): array
    {
        return [
            Column::make('created_at', __('Date'))->class('text-nowrap')
                ->render(fn (ResellerTransaction $t): string => e(Format::dateTime($t->created_at)))
                ->exportUsing(fn (ResellerTransaction $t): string => (string) $t->created_at?->toDateTimeString()),
            Column::make('type', __('Type'))->orderable()
                ->render(fn (ResellerTransaction $t): string => '<span class="badge text-bg-light border">'.e(__(ResellerTransaction::TYPES[$t->type] ?? $t->type)).'</span>')
                ->exportUsing(fn (ResellerTransaction $t): string => __(ResellerTransaction::TYPES[$t->type] ?? $t->type)),
            Column::make('description', __('Details'))->searchable(fn (Builder $q, string $term) => $q->where('description', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%"))
                ->render(fn (ResellerTransaction $t): string => e($t->description)
                    .($t->reference ? '<div class="small text-body-secondary"><code>'.e($t->reference).'</code></div>' : '')
                    .($t->user ? '<div class="small text-body-secondary">'.e($t->user->name).'</div>' : '')),
            Column::make('commission', __('Commission'))->orderable()->class('text-end text-nowrap')
                ->render(fn (ResellerTransaction $t): string => (float) $t->commission != 0.0 ? e(Format::money($t->commission)) : '—')
                ->exportUsing(fn (ResellerTransaction $t): string => (string) $t->commission),
            Column::make('amount', __('Amount'))->orderable()->class('text-end text-nowrap')
                ->render(fn (ResellerTransaction $t): string => '<span class="fw-medium '.($t->isCredit() ? 'text-success' : 'text-danger').'">'
                    .($t->isCredit() ? '+' : '−').e(Format::money(abs((float) $t->amount))).'</span>')
                ->exportUsing(fn (ResellerTransaction $t): string => (string) $t->amount),
            Column::make('balance_after', __('Balance'))->class('text-end text-nowrap')
                ->render(fn (ResellerTransaction $t): string => '<span class="fw-semibold">'.e(Format::money($t->balance_after)).'</span>')
                ->exportUsing(fn (ResellerTransaction $t): string => (string) $t->balance_after),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('type', __('Type'), collect(ResellerTransaction::TYPES)->map(fn (string $t): string => __($t))->all()),
            Filter::dateRange('created_at', __('Date')),
        ];
    }
}
