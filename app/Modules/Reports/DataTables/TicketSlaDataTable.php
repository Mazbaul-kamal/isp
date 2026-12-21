<?php

namespace App\Modules\Reports\DataTables;

use App\Modules\Support\DataTables\TicketDataTable;
use App\Modules\Support\Models\Ticket;
use App\Support\DataTables\Column;

class TicketSlaDataTable extends TicketDataTable
{
    public function title(): string
    {
        return __('Ticket SLA');
    }

    public function columns(): array
    {
        return [...parent::columns(), Column::make('outcome', __('SLA outcome'))->column(null)
            ->render(function (Ticket $ticket): string {
                if ($ticket->sla_due_at === null) {
                    return '—';
                }
                if ($ticket->isActive()) {
                    return $ticket->isOverdue() ? __('Overdue') : __('In progress');
                }

                return $ticket->missedSla() ? __('Missed') : __('Met');
            })];
    }
}
