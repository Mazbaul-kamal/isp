<?php

namespace App\Modules\Reports\DataTables;

use App\Modules\Billing\DataTables\InvoiceDataTable;
use App\Modules\Billing\Models\Invoice;
use App\Support\DataTables\Column;
use App\Support\DataTables\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AgingDataTable extends InvoiceDataTable
{
    public function title(): string
    {
        return __('Dues aging');
    }

    public function query(Request $request): Builder
    {
        return parent::query($request)->open()->where('due', '>', 0);
    }

    public function columns(): array
    {
        return [...parent::columns(), Column::make('age', __('Days overdue'))->column(null)
            ->render(fn (Invoice $invoice): string => num(max(0, (int) $invoice->due_date->diffInDays(today(), false))))];
    }

    public function filters(): array
    {
        $age = Filter::select('age', __('Aging band'), ['current' => __('Not overdue'), '30' => __('1–30 days'), '60' => __('31–60 days'), 'older' => __('Over 60 days')])
            ->using(fn (Builder $q, mixed $band) => match ($band) {
                'current' => $q->where('due_date', '>=', today()->toDateString()),
                '30' => $q->where('due_date', '>=', today()->subDays(30)->toDateString())->where('due_date', '<', today()->toDateString()),
                '60' => $q->where('due_date', '>=', today()->subDays(60)->toDateString())->where('due_date', '<', today()->subDays(30)->toDateString()),
                'older' => $q->where('due_date', '<', today()->subDays(60)->toDateString()),
                default => $q->whereRaw('1 = 0'),
            });

        return [$age, ...parent::filters()];
    }
}
