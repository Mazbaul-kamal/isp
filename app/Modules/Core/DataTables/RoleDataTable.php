<?php

namespace App\Modules\Core\DataTables;

use App\Models\User;
use App\Modules\Core\Services\RoleService;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/**
 * @extends DataTable<Role>
 */
class RoleDataTable extends DataTable
{
    public function title(): string
    {
        return __('Roles & Permissions');
    }

    public function query(Request $request): Builder
    {
        return Role::query()->where('guard_name', 'web')->withCount(['permissions', 'users']);
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('name', __('Role'))->searchable()->orderable()
                ->render(fn (Role $r): string => '<span class="fw-medium">'.e(__($r->name)).'</span>'
                    .(RoleService::isSystem($r) ? ' <span class="badge text-bg-light border ms-1">'.e(__('System')).'</span>' : ''))
                ->exportUsing(fn (Role $r): string => $r->name),
            Column::make('users_count', __('Users'))->orderable()
                ->render(fn (Role $r): string => e(Format::number($r->users_count))),
            Column::make('permissions_count', __('Permissions'))->orderable()
                ->render(fn (Role $r): string => $r->name === 'Super Admin'
                    ? e(__('All (full access)'))
                    : e(Format::number($r->permissions_count))),
            Column::make('created_at', __('Created'))->orderable()
                ->render(fn (Role $r): string => e(Format::date($r->created_at)))
                ->exportUsing(fn (Role $r): string => (string) $r->created_at?->format('Y-m-d')),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(function (Role $r) use ($actor): string {
                    if (! $actor instanceof User || ! $actor->can('roles.manage') || $r->name === 'Super Admin') {
                        return '';
                    }

                    $items = [['label' => __('Edit permissions'), 'icon' => 'pencil', 'url' => route('roles.edit', $r)]];

                    if (! RoleService::isSystem($r)) {
                        $items[] = ['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('roles.destroy', $r), 'method' => 'delete', 'confirm' => __('Delete the role :name?', ['name' => $r->name])];
                    }

                    return Html::actions($items);
                }),
        ];
    }

    public function defaultOrder(): array
    {
        return ['id', 'asc'];
    }
}
