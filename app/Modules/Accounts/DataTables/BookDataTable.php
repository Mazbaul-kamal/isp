<?php

namespace App\Modules\Accounts\DataTables;

use App\Modules\Accounts\Models\Account;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** @extends DataTable<Account> */
class BookDataTable extends DataTable
{
    public function title(): string
    {
        return __('Account books');
    }

    public function query(Request $request): Builder
    {
        return Account::query()->select('accounts.*')->selectRaw('opening_balance + COALESCE((SELECT SUM(amount) FROM transactions WHERE transactions.account_id = accounts.id), 0) AS balance');
    }

    public function columns(): array
    {
        return [
            Column::make('name', __('Account book'))->searchable()->orderable()
                ->render(fn ($row) => e($row->label())),
            Column::make('type', __('Type'))
                ->render(fn ($row) => e(__(ucfirst($row->type)))),
            Column::money('opening_balance', __('Opening balance')),
            Column::money('balance', __('Balance')),
            Column::make('actions', '')->notExportable()
                ->render(fn ($row) => auth()->user()?->can('accounts.manage')
                ? '<button type="button" class="btn btn-sm btn-white" data-remote-offcanvas="'.e(route('accounts.books.edit', $row)).'">'.e(__('Edit')).'</button>' : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('type', __('Type'), ['cash' => __('Cash'), 'bank' => __('Bank'), 'wallet' => __('Wallet')]),
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
