<?php

namespace App\Modules\Accounts\DataTables;

use App\Modules\Accounts\Models\Account;
use App\Modules\Accounts\Models\AccountTransaction;
use App\Modules\Network\Models\Zone;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** @extends DataTable<AccountTransaction> */
class LedgerDataTable extends DataTable
{
    public function title(): string
    {
        return __('Transactions');
    }

    public function query(Request $request): Builder
    {
        return AccountTransaction::query()
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->leftJoin('zones', 'zones.id', '=', 'transactions.zone_id')
            ->select('transactions.*', 'accounts.name as book', 'accounts.method', 'zones.name as zone', 'zones.name_bn as zone_bn');
    }

    public function columns(): array
    {
        return [
            Column::make('date', __('Date'))->orderable()
                ->render(fn ($row) => e(Format::date($row->date))),
            Column::make('book', __('Account book'))->column('accounts.name')->searchable()
                ->render(fn ($row) => e($row->method ? __($row->book) : $row->book)),
            Column::make('type', __('Type'))->column('transactions.type')
                ->render(fn ($row) => e(__(ucfirst($row->type)))),
            Column::make('category', __('Category'))->searchable()
                ->render(fn ($row) => e(AccountTransaction::categoryLabel($row->category))),
            Column::make('zone', __('Zone'))->column('zones.name')->searchable()
                ->render(fn ($row) => e((app()->getLocale() === 'bn' ? $row->zone_bn : null) ?: ($row->zone ?? __('Unassigned')))),
            Column::money('amount', __('Amount')),
            Column::make('reference', __('Reference'))->searchable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('account_id', __('Account book'), Account::options()),
            Filter::select('type', __('Type'), ['income' => __('Income'), 'expense' => __('Expense'), 'transfer' => __('Transfer')])->using(fn (Builder $q, $value) => $q->where('transactions.type', $value)),
            Filter::select('zone_id', __('Zone'), Zone::treeOptions()),
            Filter::dateRange('date', __('Date')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['id', 'desc'];
    }
}
