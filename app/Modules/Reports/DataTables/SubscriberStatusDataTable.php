<?php

namespace App\Modules\Reports\DataTables;

use App\Modules\Subscribers\DataTables\SubscriberDataTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SubscriberStatusDataTable extends SubscriberDataTable
{
    public string $status = 'active';

    public function title(): string
    {
        return $this->status === 'active' ? __('Active subscribers') : __('Expired subscribers');
    }

    public function query(Request $request): Builder
    {
        return parent::query($request)->where('status', $this->status);
    }

    public function filters(): array
    {
        return array_values(array_filter(parent::filters(), fn ($filter) => $filter->key !== 'status'));
    }

    public function bulkActions(): array
    {
        return [];
    }
}
