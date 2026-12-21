<?php

namespace App\Modules\Subscribers\DataTables;

use App\Models\User;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * @extends DataTable<Subscriber>
 */
class SubscriberDataTable extends DataTable
{
    public function title(): string
    {
        return __('Subscribers');
    }

    public function query(Request $request): Builder
    {
        return Subscriber::query()
            ->with(['zone:id,name,name_bn', 'package:id,name,name_bn,download_mbps,upload_mbps,price', 'router:id,name'])
            ->inSelectedZone();
    }

    public function columns(): array
    {
        return [
            Column::make('code', __('ID'))->searchable()->orderable()
                ->render(fn (Subscriber $s): string => '<a class="fw-medium" href="'.e(route('subscribers.show', $s)).'">'.e($s->code).'</a>'),
            Column::make('name', __('Subscriber'))->orderable()
                ->searchable(fn (Builder $q, string $term) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('name_bn', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', '%'.Format::toAsciiDigits($term).'%')
                    ->orWhere('pppoe_username', 'like', "%{$term}%")
                    ->when(auth()->user()?->can('subscribers.kyc'), fn (Builder $q) => $q->orWhere('nid', Format::toAsciiDigits($term))))
                ->render(fn (Subscriber $s): string => '<a class="fw-medium text-reset" href="'.e(route('subscribers.show', $s)).'">'.e($s->name).'</a>'
                    .'<div class="small text-body-secondary">'.e(Format::digits($s->phone ?? '—')).($s->name_bn ? ' · '.e($s->name_bn) : '').'</div>')
                ->exportUsing(fn (Subscriber $s): string => $s->name),
            Column::make('phone', __('Mobile'))->hidden()->exportUsing(fn (Subscriber $s): ?string => $s->phone),
            Column::make('zone', __('Zone'))->column(null)
                ->render(fn (Subscriber $s): string => e($s->zone?->localName() ?? '—')),
            Column::make('package', __('Package'))->column(null)
                ->render(fn (Subscriber $s): string => $s->package
                    ? e($s->package->localName()).'<div class="small text-body-secondary">'.e($s->package->speedLabel()).' · '.e(Format::money($s->package->price)).'</div>'
                    : '—')
                ->exportUsing(fn (Subscriber $s): string => (string) $s->package?->name),
            Column::make('pppoe_username', __('PPPoE username'))->searchable()->orderable()
                ->render(fn (Subscriber $s): string => $s->pppoe_username ? '<code>'.e($s->pppoe_username).'</code>' : ($s->static_ip ? '<code>'.e($s->static_ip).'</code>' : '—'))
                ->exportUsing(fn (Subscriber $s): string => (string) ($s->pppoe_username ?: $s->static_ip)),
            Column::make('expires_at', __('Expires'))->orderable()
                ->render(fn (Subscriber $s): string => $s->expires_at
                    ? '<span class="'.($s->expires_at->isPast() ? 'text-danger' : '').'">'.e(Format::date($s->expires_at)).'</span>'
                    : '—')
                ->exportUsing(fn (Subscriber $s): string => (string) $s->expires_at?->toDateString()),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (Subscriber $s): string => Html::badge($s->status).self::syncIcon($s))
                ->exportUsing(fn (Subscriber $s): string => __(Subscriber::STATUSES[$s->status] ?? $s->status)),
            Column::make('router', __('Router'))->column(null)->hidden()
                ->render(fn (Subscriber $s): string => e($s->router->name ?? '—')),
            Column::make('created_at', __('Added'))->orderable()->hidden()
                ->render(fn (Subscriber $s): string => e(Format::date($s->created_at))),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (Subscriber $s): string => '<a class="btn btn-sm btn-ghost" href="'.e(route('subscribers.show', $s)).'"><i class="bi bi-chevron-right"></i><span class="visually-hidden">'.e(__('Open')).'</span></a>'),
        ];
    }

    public static function syncIcon(Subscriber $subscriber): string
    {
        return match ($subscriber->sync_status) {
            'failed' => ' <i class="bi bi-exclamation-triangle-fill text-danger" title="'.e(__('Router sync failed')).'"></i>',
            'pending' => ' <i class="bi bi-arrow-repeat text-warning" title="'.e(__('Waiting to sync with router')).'"></i>',
            default => '',
        };
    }

    public function filters(): array
    {
        return [
            Filter::select('status', __('Status'), collect(Subscriber::STATUSES)->map(fn (string $s): string => __($s))->all()),
            Filter::select('zone_id', __('Zone'), Zone::treeOptions())
                ->using(function (Builder $q, mixed $value): void {
                    $zone = Zone::query()->find($value);
                    $q->whereIn('zone_id', $zone ? [$zone->id, ...$zone->descendantIds()] : [0]);
                }),
            Filter::select('package_id', __('Package'), Package::query()->orderBy('price')->get()->mapWithKeys(fn (Package $p) => [$p->id => $p->localName()])->all()),
            Filter::select('router_id', __('Router'), Router::query()->orderBy('name')->pluck('name', 'id')->all()),
            Filter::select('sync_status', __('Router sync'), ['failed' => __('Failed'), 'pending' => __('Pending')]),
            Filter::dateRange('expires_at', __('Expires')),
            ...$this->resellerFilter(),
        ];
    }

    /**
     * @return list<Filter>
     */
    private function resellerFilter(): array
    {
        if (! app(ModuleRegistry::class)->isEnabled('resellers')) {
            return [];
        }

        $options = ['own' => __('Own subscribers')] + Reseller::query()->orderBy('name')->get()
            ->mapWithKeys(fn (Reseller $r) => [(string) $r->id => $r->displayName()])->all();

        return [
            Filter::select('reseller_id', __('Reseller'), $options)
                ->using(fn (Builder $q, mixed $value) => $value === 'own' ? $q->whereNull('reseller_id') : $q->where('reseller_id', $value)),
        ];
    }

    public function bulkActions(): array
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->can('subscribers.sync')) {
            return [];
        }

        return [
            'sync' => ['label' => __('Sync to router'), 'url' => route('subscribers.bulk'), 'confirm' => __('Push the selected subscribers to their routers again?')],
        ];
    }

    public function defaultOrder(): array
    {
        return ['code', 'desc'];
    }
}
