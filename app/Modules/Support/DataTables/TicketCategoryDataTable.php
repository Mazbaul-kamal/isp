<?php

namespace App\Modules\Support\DataTables;

use App\Models\User;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<TicketCategory>
 */
class TicketCategoryDataTable extends DataTable
{
    public function title(): string
    {
        return __('Ticket Categories');
    }

    public function query(Request $request): Builder
    {
        return TicketCategory::query()->withCount(['tickets as open_tickets_count' => fn (Builder $q) => $q->whereIn('status', Ticket::ACTIVE_STATUSES)]);
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('name', __('Category'))->orderable()
                ->searchable(fn (Builder $q, string $term) => $q->where('name', 'like', "%{$term}%")->orWhere('name_bn', 'like', "%{$term}%"))
                ->render(fn (TicketCategory $c): string => '<span class="fw-medium">'.e($c->name).'</span>'.($c->name_bn ? '<div class="small text-body-secondary">'.e($c->name_bn).'</div>' : ''))
                ->exportUsing(fn (TicketCategory $c): string => $c->name),
            Column::make('sla_hours', __('SLA'))->orderable()
                ->render(fn (TicketCategory $c): string => e(__(':hours hours', ['hours' => Format::number($c->sla_hours)]))),
            Column::make('open_tickets_count', __('Open tickets'))->orderable()->class('text-end')
                ->render(fn (TicketCategory $c): string => e(Format::number((int) $c->getAttribute('open_tickets_count')))),
            Column::make('is_active', __('Status'))->orderable()
                ->render(fn (TicketCategory $c): string => Html::badge($c->is_active ? 'active' : 'inactive'))
                ->exportUsing(fn (TicketCategory $c): string => $c->is_active ? __('Active') : __('Inactive')),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end text-nowrap')
                ->render(fn (TicketCategory $c): string => $actor instanceof User && $actor->can('tickets.categories')
                    ? '<div class="d-flex justify-content-end gap-1"><button type="button" class="btn btn-sm btn-white" data-remote-offcanvas="'.e(route('ticket-categories.edit', $c)).'"><i class="bi bi-pencil"></i> '.e(__('Edit')).'</button>'
                        .Html::actions([['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('ticket-categories.destroy', $c), 'method' => 'delete', 'confirm' => __('Delete category :name? Its tickets keep it in their history.', ['name' => $c->name])]]).'</div>'
                    : ''),
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
