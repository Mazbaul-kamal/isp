<?php

namespace App\Modules\Portal\DataTables;

use App\Models\User;
use App\Modules\Portal\Models\PackageRequest;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<PackageRequest>
 */
class PackageRequestDataTable extends DataTable
{
    public function title(): string
    {
        return __('Package requests');
    }

    public function query(Request $request): Builder
    {
        return PackageRequest::query()->with(['subscriber:id,code,name,phone', 'fromPackage:id,name,name_bn,price', 'toPackage:id,name,name_bn,price', 'handler:id,name']);
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('created_at', __('Requested'))->orderable()->class('text-nowrap')
                ->render(fn (PackageRequest $r): string => e(Format::dateTime($r->created_at)))
                ->exportUsing(fn (PackageRequest $r): string => (string) $r->created_at?->toDateTimeString()),
            Column::make('subscriber_id', __('Subscriber'))
                ->searchable(fn (Builder $q, string $term) => $q->whereHas('subscriber', fn (Builder $s) => $s->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                ->render(fn (PackageRequest $r): string => '<a href="'.e(route('subscribers.show', $r->subscriber)).'" class="fw-medium">'.e($r->subscriber->name).'</a><div class="small text-body-secondary">'.e($r->subscriber->code.' · '.$r->subscriber->phone).'</div>')
                ->exportUsing(fn (PackageRequest $r): string => $r->subscriber->code.' '.$r->subscriber->name),
            Column::make('change', __('Change'))->column(null)
                ->render(fn (PackageRequest $r): string => e(($r->fromPackage?->localName() ?? '—').' → '.$r->toPackage->localName())
                    .'<div class="small text-body-secondary">'.e(Format::money($r->fromPackage->price ?? 0).' → '.Format::money($r->toPackage->price)).'</div>'
                    .($r->note ? '<div class="small fst-italic">'.e($r->note).'</div>' : ''))
                ->exportUsing(fn (PackageRequest $r): string => ($r->fromPackage->name ?? '—').' → '.$r->toPackage->name),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (PackageRequest $r): string => Html::badge($r->status, $r->statusLabel())
                    .($r->handled_at && $r->status !== PackageRequest::STATUS_CANCELLED ? '<div class="small text-body-secondary">'.e(trim(($r->handler->name ?? '').' · '.Format::date($r->handled_at), ' ·')).'</div>' : '')
                    .($r->reject_reason ? '<div class="small">'.e($r->reject_reason).'</div>' : ''))
                ->exportUsing(fn (PackageRequest $r): string => $r->statusLabel()),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end text-nowrap')
                ->render(fn (PackageRequest $r): string => $r->isPending() && $actor instanceof User && $actor->can('subscribers.package')
                    ? '<div class="d-flex justify-content-end gap-1">'
                        .'<form method="POST" action="'.e(route('package-requests.approve', $r)).'" data-confirm="'.e(__('Move :name to :package now? The price difference for the rest of this period goes on the next bill.', ['name' => $r->subscriber->name, 'package' => $r->toPackage->name])).'">'
                        .'<input type="hidden" name="_token" value="'.e(csrf_token()).'"><button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> '.e(__('Approve')).'</button></form>'
                        .'<button type="button" class="btn btn-sm btn-white text-danger" data-remote-offcanvas="'.e(route('package-requests.reject.form', $r)).'"><i class="bi bi-x-lg"></i> '.e(__('Reject')).'</button></div>'
                    : ''),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', __('Status'), array_map(fn (string $l): string => __($l), PackageRequest::STATUSES)),
            Filter::dateRange('created_at', __('Requested')),
        ];
    }

    public function defaultOrder(): array
    {
        return ['created_at', 'desc'];
    }
}
