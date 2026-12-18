<?php

namespace App\Modules\Network\DataTables;

use App\Models\User;
use App\Modules\Network\Models\Package;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<Package>
 */
class PackageDataTable extends DataTable
{
    public function title(): string
    {
        return __('Packages');
    }

    public function query(Request $request): Builder
    {
        return Package::query();
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('name', __('Package'))->searchable(fn (Builder $q, string $s) => $q->where('name', 'like', "%{$s}%")->orWhere('name_bn', 'like', "%{$s}%"))->orderable()
                ->render(fn (Package $p): string => '<span class="fw-medium">'.e($p->localName()).'</span>'.($p->description ? '<div class="small text-body-secondary text-truncate text-cap">'.e($p->description).'</div>' : ''))
                ->exportUsing(fn (Package $p): string => $p->name),
            Column::make('download_mbps', __('Speed'))->orderable()
                ->render(fn (Package $p): string => '<span class="fw-semibold">'.e($p->speedLabel()).'</span>')
                ->exportUsing(fn (Package $p): string => $p->download_mbps.'/'.$p->upload_mbps),
            Column::make('price', __('Monthly price'))->orderable()->class('text-end')
                ->render(fn (Package $p): string => '<span class="fw-semibold">'.e(bdt($p->price)).'</span>')
                ->exportUsing(fn (Package $p): string => (string) $p->price),
            Column::make('connection_type', __('Type'))->orderable()
                ->render(fn (Package $p): string => '<span class="badge text-bg-light border">'.e(__(Package::TYPES[$p->connection_type] ?? $p->connection_type)).'</span>'),
            Column::make('router_profile', __('Router profile'))->searchable()
                ->render(fn (Package $p): string => $p->router_profile ? '<code>'.e($p->router_profile).'</code>' : '—'),
            Column::make('validity_days', __('Validity'))->orderable()
                ->render(fn (Package $p): string => e(__(':days days', ['days' => Format::number($p->validity_days)]))),
            Column::make('is_active', __('Status'))->orderable()
                ->render(fn (Package $p): string => Html::badge($p->is_active ? 'active' : 'inactive'))
                ->exportUsing(fn (Package $p): string => $p->is_active ? __('Active') : __('Inactive')),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (Package $p): string => $actor instanceof User && $actor->can('packages.manage') ? Html::actions([
                    ['label' => __('Edit'), 'icon' => 'pencil', 'url' => route('packages.edit', $p)],
                    ['label' => $p->is_active ? __('Deactivate') : __('Activate'), 'icon' => $p->is_active ? 'pause-circle' : 'play-circle', 'url' => route('packages.toggle', $p), 'method' => 'patch'],
                    ['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('packages.destroy', $p), 'method' => 'delete', 'confirm' => __('Delete package :name?', ['name' => $p->name])],
                ]) : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('connection_type', __('Type'), collect(Package::TYPES)->map(fn (string $t): string => __($t))->all()),
            Filter::select('is_active', __('Status'), ['1' => __('Active'), '0' => __('Inactive')]),
        ];
    }

    public function defaultOrder(): array
    {
        return ['price', 'asc'];
    }
}
