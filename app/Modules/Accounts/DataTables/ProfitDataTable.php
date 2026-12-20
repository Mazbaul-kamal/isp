<?php

namespace App\Modules\Accounts\DataTables;

use App\Modules\Accounts\Models\AccountTransaction;
use App\Modules\Network\Models\Zone;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** @extends DataTable<AccountTransaction> */
class ProfitDataTable extends DataTable
{
    public function title(): string
    {
        return __('Profit and loss by zone');
    }

    public function query(Request $request): Builder
    {
        return AccountTransaction::query()
            ->leftJoin('zones', 'zones.id', '=', 'transactions.zone_id')
            ->whereIn('transactions.type', ['income', 'expense'])
            ->groupBy('transactions.zone_id', 'zones.name', 'zones.name_bn')
            ->select('zones.name', 'zones.name_bn')
            ->selectRaw("COALESCE(transactions.zone_id, 0) AS id,
                SUM(CASE WHEN transactions.type = 'income' THEN amount ELSE 0 END) AS income,
                -SUM(CASE WHEN transactions.type = 'expense' THEN amount ELSE 0 END) AS expense,
                SUM(amount) AS profit");
    }

    public function columns(): array
    {
        return [
            Column::make('name', __('Zone'))->column('zones.name')->orderable()->searchable(fn (Builder $q, string $term) => $q->where('zones.name', 'like', "%{$term}%")->orWhere('zones.name_bn', 'like', "%{$term}%"))
                ->render(fn ($row) => e((app()->getLocale() === 'bn' ? $row->name_bn : null) ?: ($row->name ?? __('Unassigned')))),
            Column::money('income', __('Income')),
            Column::money('expense', __('Expense')),
            Column::money('profit', __('Net profit')),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::dateRange('date', __('Date')),
            Filter::select('zone_id', __('Zone'), Zone::treeOptions()),
        ];
    }

    public function defaultOrder(): array
    {
        return ['profit', 'desc'];
    }
}
