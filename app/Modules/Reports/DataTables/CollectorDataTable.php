<?php

namespace App\Modules\Reports\DataTables;

use App\Modules\Billing\Models\Payment;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** @extends DataTable<Payment> */
class CollectorDataTable extends DataTable
{
    public function title(): string
    {
        return __('Collector performance');
    }

    public function query(Request $request): Builder
    {
        return Payment::query()->join('users', 'users.id', '=', 'payments.collected_by')
            ->where('payments.status', 'verified')->where('source', 'collector')
            ->whereIn('subscriber_id', Subscriber::withTrashed()->inSelectedZone()->select('id'))
            ->groupBy('users.id', 'users.name')->select('users.id', 'users.name')
            ->selectRaw('COUNT(*) AS receipts, COUNT(DISTINCT subscriber_id) AS customers, SUM(amount) AS collected');
    }

    public function columns(): array
    {
        return [Column::make('name', __('Collector'))->column('users.name')->searchable()->orderable(),
            Column::make('receipts', __('Receipts'))->orderable(), Column::make('customers', __('Subscribers'))->orderable(),
            Column::money('collected', __('Collected'))];
    }

    public function filters(): array
    {
        return [Filter::dateRange('collected_at', __('Collection date'))];
    }

    public function defaultOrder(): array
    {
        return ['collected', 'desc'];
    }
}
