@extends('layouts.app')
@php
    use App\Support\Format;
    use App\Support\Html;
    use App\Modules\Subscribers\Models\Subscriber;
    use App\Modules\Subscribers\Models\NetworkSyncLog;
    $user = auth()->user();
    $statusActions = [
        Subscriber::STATUS_ACTIVE => ['Activate', 'play-circle', ''],
        Subscriber::STATUS_SUSPENDED => ['Suspend', 'pause-circle', ''],
        Subscriber::STATUS_TERMINATED => ['Terminate', 'x-octagon', 'text-danger'],
    ];
    $showTickets = $user->can('tickets.view') && app(\App\Modules\Core\Services\ModuleRegistry::class)->isEnabled('support');
    $tab = match (true) {
        request('tab') === 'billing' && $user->can('billing.view') => 'billing',
        request('tab') === 'tickets' && $showTickets => 'tickets',
        request('tab') === 'equipment' && $showEquipment => 'equipment',
        default => 'connection',
    };
    $canDelete = $user->can('subscribers.delete') && in_array($subscriber->status, [Subscriber::STATUS_PENDING, Subscriber::STATUS_TERMINATED], true);
@endphp
@section('title', $subscriber->name)

@section('content')
    <x-page-header :title="$subscriber->name" :breadcrumbs="[__('Subscribers') => route('subscribers.index'), $subscriber->code => null]">
        <x-slot:actions>
            @can('subscribers.update')
                <a href="{{ route('subscribers.edit', $subscriber) }}" class="btn btn-white"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
            @endcan
            @can('payments.collect')
                <button type="button" class="btn btn-success" data-remote-offcanvas="{{ route('payments.create', $subscriber) }}"><i class="bi bi-cash-coin"></i> {{ __('Receive payment') }}</button>
            @endcan
            <div class="dropdown">
                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-lightning-charge"></i> {{ __('Actions') }}</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @can('subscribers.status')
                        @foreach ($transitions as $to)
                            @isset($statusActions[$to])
                                <li><button type="button" class="dropdown-item {{ $statusActions[$to][2] }}" data-remote-offcanvas="{{ route('subscribers.status.form', [$subscriber, 'status' => $to]) }}"><i class="bi bi-{{ $statusActions[$to][1] }}"></i> {{ __($statusActions[$to][0]) }}</button></li>
                            @endisset
                        @endforeach
                    @endcan
                    @if (! $subscriber->isTerminated())
                        @can('subscribers.package')
                            <li><button type="button" class="dropdown-item" data-remote-offcanvas="{{ route('subscribers.package.form', $subscriber) }}"><i class="bi bi-arrow-down-up"></i> {{ __('Change package') }}</button></li>
                        @endcan
                        @can('subscribers.update')
                            <li><button type="button" class="dropdown-item" data-remote-offcanvas="{{ route('subscribers.shift.form', $subscriber) }}"><i class="bi bi-house-gear"></i> {{ __('Shift address') }}</button></li>
                        @endcan
                    @endif
                    @canany(['billing.generate', 'billing.charges'])
                        <li><hr class="dropdown-divider"></li>
                        @can('billing.charges')
                            <li><button type="button" class="dropdown-item" data-remote-offcanvas="{{ route('charges.create', $subscriber) }}"><i class="bi bi-plus-circle"></i> {{ __('Add charge') }}</button></li>
                        @endcan
                        @can('billing.generate')
                            @if ($subscriber->status === Subscriber::STATUS_ACTIVE)
                                <li>
                                    <form method="POST" action="{{ route('invoices.generate', $subscriber) }}">@csrf
                                        <button type="submit" class="dropdown-item"><i class="bi bi-receipt"></i> {{ __('Generate bill') }}</button>
                                    </form>
                                </li>
                            @endif
                        @endcan
                    @endcanany
                    @can('subscribers.sync')
                        @if ($subscriber->hasNetworkAccount())
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('subscribers.sync', $subscriber) }}">@csrf
                                    <button type="submit" class="dropdown-item"><i class="bi bi-arrow-repeat"></i> {{ __('Sync to router') }}</button>
                                </form>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('subscribers.disconnect', $subscriber) }}" data-confirm="{{ __('Disconnect the live session? The modem reconnects on its own.') }}">@csrf
                                    <button type="submit" class="dropdown-item"><i class="bi bi-plug"></i> {{ __('Disconnect session') }}</button>
                                </form>
                            </li>
                        @endif
                    @endcan
                    @if ($canDelete)
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('subscribers.destroy', $subscriber) }}" data-confirm="{{ __('Delete subscriber :name? This can be restored by an administrator.', ['name' => $subscriber->name]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash"></i> {{ __('Delete') }}</button>
                            </form>
                        </li>
                    @endif
                </ul>
            </div>
        </x-slot:actions>
    </x-page-header>

    @if ($subscriber->sync_status === 'failed')
        <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
            <i class="bi bi-exclamation-triangle"></i>
            <div class="flex-grow-1">
                <div class="fw-medium">{{ __('The last router change failed.') }}</div>
                <div class="small">{{ $syncLogs->firstWhere('status', 'failed')?->error }}</div>
            </div>
            @can('subscribers.sync')
                <form method="POST" action="{{ route('subscribers.sync', $subscriber) }}">@csrf
                    <button type="submit" class="btn btn-sm btn-white">{{ __('Try again') }}</button>
                </form>
            @endcan
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-4">
            <x-card class="mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    {!! Html::avatar($subscriber->photoUrl(), $subscriber->initials(), 'lg') !!}
                    <div class="min-w-0">
                        <div class="fs-5 fw-semibold text-truncate">{{ $subscriber->name }}</div>
                        @if ($subscriber->name_bn)
                            <div class="text-body-secondary">{{ $subscriber->name_bn }}</div>
                        @endif
                        <div class="mt-1 d-flex gap-2 align-items-center">
                            <code>{{ $subscriber->code }}</code>
                            {!! Html::badge($subscriber->status) !!}
                        </div>
                    </div>
                </div>
                <dl class="row small mb-0 detail-list">
                    <dt class="col-5">{{ __('Mobile') }}</dt>
                    <dd class="col-7">@if ($subscriber->phone)<a href="tel:{{ $subscriber->phone }}">{{ Format::digits($subscriber->phone) }}</a>@else — @endif</dd>
                    @if ($subscriber->alt_phone)
                        <dt class="col-5">{{ __('Alternative mobile') }}</dt><dd class="col-7">{{ Format::digits($subscriber->alt_phone) }}</dd>
                    @endif
                    @if ($subscriber->email)
                        <dt class="col-5">{{ __('Email') }}</dt><dd class="col-7 text-break">{{ $subscriber->email }}</dd>
                    @endif
                    <dt class="col-5">{{ __('Address') }}</dt><dd class="col-7">{{ $subscriber->address ?: '—' }}</dd>
                    <dt class="col-5">{{ __('Zone') }}</dt><dd class="col-7">{{ $subscriber->zone?->localName() ?? '—' }}</dd>
                    @if ($subscriber->reseller)
                        <dt class="col-5">{{ __('Reseller') }}</dt>
                        <dd class="col-7">@can('resellers.view')<a href="{{ route('resellers.show', $subscriber->reseller) }}">{{ $subscriber->reseller->displayName() }}</a>@else{{ $subscriber->reseller->displayName() }}@endcan</dd>
                    @endif
                    @if ($subscriber->upazila)
                        <dt class="col-5">{{ __('Upazila') }}</dt><dd class="col-7">{{ $subscriber->upazila->localName() }}, {{ $subscriber->upazila->district->localName() }}</dd>
                    @endif
                    @can('subscribers.kyc')
                        <dt class="col-5">{{ __('NID number') }}</dt><dd class="col-7">{{ $subscriber->nid ? Format::digits($subscriber->nid) : '—' }}</dd>
                        @if ($subscriber->guardian_name)
                            <dt class="col-5">{{ __('Father / husband name') }}</dt><dd class="col-7">{{ $subscriber->guardian_name }}</dd>
                        @endif
                        @if ($subscriber->dob)
                            <dt class="col-5">{{ __('Date of birth') }}</dt><dd class="col-7">{{ Format::date($subscriber->dob) }}</dd>
                        @endif
                    @endcan
                    <dt class="col-5">{{ __('Added') }}</dt><dd class="col-7">{{ Format::date($subscriber->created_at) }}@if ($subscriber->creator) · {{ $subscriber->creator->name }}@endif</dd>
                    @if ($connection)
                        <dt class="col-5">{{ __('Connection request') }}</dt><dd class="col-7"><a href="{{ route('connections.show', $connection) }}">{{ $connection->number }}</a></dd>
                    @endif
                </dl>
                @if ($subscriber->notes)
                    <div class="border-top mt-3 pt-3 small">{{ $subscriber->notes }}</div>
                @endif
            </x-card>
        </div>

        <div class="col-xl-8">
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <x-stat-card class="stat-card-compact" :label="__('Package')" :value="$subscriber->package?->speedLabel() ?? '—'" icon="speedometer" :hint="$subscriber->package ? $subscriber->package->localName().' · '.Format::money($subscriber->package->price) : null" />
                </div>
                <div class="col-6 col-lg-3">
                    <x-stat-card class="stat-card-compact" :label="__('Expires')" :value="$subscriber->expires_at ? Format::date($subscriber->expires_at) : '—'" icon="calendar-event" :tone="$subscriber->expires_at?->isPast() ? 'danger' : 'info'"
                        :hint="$subscriber->expires_at ? Format::ago($subscriber->expires_at) : null" />
                </div>
                <div class="col-6 col-lg-3">
                    @if ($outstanding > 0)
                        <x-stat-card class="stat-card-compact" :label="__('Due')" :value="Format::money($outstanding)" icon="receipt" tone="danger"
                            :hint="$subscriber->billing_day ? __('Billing day :day', ['day' => Format::number($subscriber->billing_day)]) : null" />
                    @else
                        <x-stat-card class="stat-card-compact" :label="(float) $subscriber->balance > 0 ? __('Advance') : __('Due')" :value="Format::money(max(0, (float) $subscriber->balance))" icon="receipt" tone="success"
                            :hint="$subscriber->billing_day ? __('Billing day :day', ['day' => Format::number($subscriber->billing_day)]) : null" />
                    @endif
                </div>
                <div class="col-6 col-lg-3">
                    <x-stat-card class="stat-card-compact" :label="__('Router sync')" :value="match ($subscriber->sync_status) { 'synced' => __('Synced'), 'failed' => __('Failed'), 'pending' => __('Pending'), default => '—' }"
                        icon="arrow-repeat" :tone="match ($subscriber->sync_status) { 'synced' => 'success', 'failed' => 'danger', default => 'primary' }"
                        :hint="$subscriber->synced_at ? Format::ago($subscriber->synced_at) : null" />
                </div>
            </div>

            <x-card flush>
                <x-slot:header>
                    <ul class="nav nav-tabs card-header-tabs" role="tablist">
                        <li class="nav-item" role="presentation"><button @class(['nav-link', 'active' => $tab === 'connection']) data-bs-toggle="tab" data-bs-target="#tab-connection" type="button" role="tab">{{ __('Connection') }}</button></li>
                        @can('billing.view')
                            <li class="nav-item" role="presentation"><button @class(['nav-link', 'active' => $tab === 'billing']) data-bs-toggle="tab" data-bs-target="#tab-billing" type="button" role="tab">{{ __('Billing') }}</button></li>
                        @endcan
                        @if ($showTickets)
                            <li class="nav-item" role="presentation"><button @class(['nav-link', 'active' => $tab === 'tickets']) data-bs-toggle="tab" data-bs-target="#tab-tickets" type="button" role="tab">{{ __('Tickets') }}</button></li>
                        @endif
                        @if ($showEquipment)
                            <li class="nav-item" role="presentation"><button @class(['nav-link', 'active' => $tab === 'equipment']) data-bs-toggle="tab" data-bs-target="#tab-equipment" type="button" role="tab">{{ __('Equipment') }}</button></li>
                        @endif
                        @can('subscribers.kyc')
                            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-documents" type="button" role="tab">{{ __('Documents') }} <span class="badge text-bg-light">{{ Format::number($subscriber->media->count()) }}</span></button></li>
                        @endcan
                        <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-history" type="button" role="tab">{{ __('History') }}</button></li>
                        <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-sync" type="button" role="tab">{{ __('Router sync') }}</button></li>
                    </ul>
                </x-slot:header>

                <div class="tab-content card-body">
                    <div @class(['tab-pane fade', 'show active' => $tab === 'connection']) id="tab-connection" role="tabpanel">
                        <dl class="row small mb-0 detail-list">
                            <dt class="col-sm-4">{{ __('Connection type') }}</dt><dd class="col-sm-8">{{ __(App\Modules\Network\Models\Package::TYPES[$subscriber->connection_type] ?? $subscriber->connection_type) }}</dd>
                            <dt class="col-sm-4">{{ __('Router') }}</dt>
                            <dd class="col-sm-8">
                                @if ($subscriber->router)
                                    @can('routers.view')<a href="{{ route('routers.show', $subscriber->router) }}">{{ $subscriber->router->name }}</a>@else{{ $subscriber->router->name }}@endcan
                                @else — @endif
                            </dd>
                            <dt class="col-sm-4">{{ __('PPPoE username') }}</dt><dd class="col-sm-8"><code>{{ $subscriber->pppoe_username ?: '—' }}</code></dd>
                            @can('subscribers.update')
                                <dt class="col-sm-4">{{ __('PPPoE password') }}</dt>
                                <dd class="col-sm-8" x-data="{ show: false }">
                                    <code x-show="show" x-cloak>{{ $subscriber->pppoe_password }}</code>
                                    <span x-show="! show">••••••</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 ms-2" x-on:click="show = ! show" x-text="show ? @js(__('Hide')) : @js(__('Show'))"></button>
                                </dd>
                            @endcan
                            @if ($subscriber->static_ip)
                                <dt class="col-sm-4">{{ __('Static IP') }}</dt><dd class="col-sm-8"><code>{{ $subscriber->static_ip }}</code></dd>
                            @endif
                            <dt class="col-sm-4">{{ __('Box / ODB') }}</dt><dd class="col-sm-8">{{ $subscriber->networkNode?->label() ?? '—' }}@if ($subscriber->port) · {{ __('Port') }} {{ $subscriber->port }}@endif</dd>
                            <dt class="col-sm-4">{{ __('ONU MAC') }}</dt><dd class="col-sm-8"><code>{{ $subscriber->onu_mac ?: '—' }}</code></dd>
                            <dt class="col-sm-4">{{ __('ONU serial') }}</dt><dd class="col-sm-8">{{ $subscriber->onu_serial ?: '—' }}</dd>
                            <dt class="col-sm-4">{{ __('Connection date') }}</dt><dd class="col-sm-8">{{ $subscriber->connection_date ? Format::date($subscriber->connection_date) : '—' }}</dd>
                            @if ($subscriber->suspended_until)
                                <dt class="col-sm-4">{{ __('Resume on') }}</dt><dd class="col-sm-8">{{ Format::date($subscriber->suspended_until) }}</dd>
                            @endif
                        </dl>
                    </div>

                    @can('billing.view')
                        <div @class(['tab-pane fade', 'show active' => $tab === 'billing']) id="tab-billing" role="tabpanel">
                            @include('billing.partials.subscriber-tab')
                        </div>
                    @endcan

                    @if ($showTickets)
                        <div @class(['tab-pane fade', 'show active' => $tab === 'tickets']) id="tab-tickets" role="tabpanel">
                            @include('support.partials.subscriber-tab')
                        </div>
                    @endif
                    @if ($showEquipment)
                        <div @class(['tab-pane fade', 'show active' => $tab === 'equipment']) id="tab-equipment" role="tabpanel">
                            @include('inventory.partials.subscriber-tab')
                        </div>
                    @endif

                    @can('subscribers.kyc')
                        <div class="tab-pane fade" id="tab-documents" role="tabpanel">
                            @forelse ($subscriber->media->groupBy('collection_name') as $collection => $files)
                                <h3 class="fs-6 fw-semibold mb-2 {{ $loop->first ? '' : 'mt-4' }}">{{ __(Subscriber::DOCUMENTS[$collection] ?? $collection) }}</h3>
                                <div class="row g-3">
                                    @foreach ($files as $file)
                                        <div class="col-6 col-md-4">
                                            <div class="document-tile">
                                                <a href="{{ route('subscribers.media', [$subscriber, $file]) }}" target="_blank" rel="noopener" class="document-preview">
                                                    @if (str_starts_with($file->mime_type, 'image/'))
                                                        <img src="{{ route('subscribers.media', [$subscriber, $file]) }}" alt="{{ $file->file_name }}" loading="lazy">
                                                    @else
                                                        <i class="bi bi-file-earmark-pdf"></i>
                                                    @endif
                                                </a>
                                                <div class="d-flex align-items-center gap-1 p-2">
                                                    <span class="small text-truncate flex-grow-1" title="{{ $file->file_name }}">{{ $file->file_name }}</span>
                                                    @can('subscribers.update')
                                                        <form method="POST" action="{{ route('subscribers.media.destroy', [$subscriber, $file]) }}" data-confirm="{{ __('Remove this document?') }}">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-ghost text-danger"><i class="bi bi-trash"></i><span class="visually-hidden">{{ __('Remove') }}</span></button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <x-empty-state icon="file-earmark-person" :title="__('No documents yet')" :text="__('Add the photo and NID copy from Edit.')" />
                            @endforelse
                        </div>
                    @endcan

                    <div class="tab-pane fade" id="tab-history" role="tabpanel">
                        @php
                            $events = collect()
                                ->merge($subscriber->statusLogs->map(fn ($l) => ['at' => $l->created_at, 'icon' => 'flag', 'title' => $l->from_status ? __('Status: :from → :to', ['from' => __(Subscriber::STATUSES[$l->from_status] ?? $l->from_status), 'to' => __(Subscriber::STATUSES[$l->to_status] ?? $l->to_status)]) : __('Subscriber added'), 'text' => $l->reason, 'by' => $l->user?->name]))
                                ->merge($subscriber->packageChanges->map(fn ($c) => ['at' => $c->created_at, 'icon' => 'arrow-down-up', 'title' => __('Package: :from → :to', ['from' => $c->fromPackage?->localName() ?? '—', 'to' => $c->toPackage?->localName() ?? '—']), 'text' => trim(((float) $c->prorata_amount != 0 ? __('Pro-rata :amount for :days days', ['amount' => Format::money($c->prorata_amount), 'days' => Format::number($c->days_remaining)]) : '').' '.($c->note ?? '')), 'by' => $c->user?->name]))
                                ->merge($subscriber->shifts->map(fn ($s) => ['at' => $s->created_at, 'icon' => 'house-gear', 'title' => __('Shifted to a new address'), 'text' => trim($s->to_address.((float) $s->charge > 0 ? ' · '.__('Charge :amount', ['amount' => Format::money($s->charge)]) : '')), 'by' => $s->user?->name]))
                                ->sortByDesc('at');
                        @endphp
                        @if ($events->isEmpty())
                            <x-empty-state icon="clock-history" :title="__('No history yet')" />
                        @else
                            <ul class="timeline">
                                @foreach ($events as $event)
                                    <li class="timeline-item">
                                        <span class="timeline-icon"><i class="bi bi-{{ $event['icon'] }}"></i></span>
                                        <div>
                                            <div class="fw-medium">{{ $event['title'] }}</div>
                                            @if ($event['text'])<div class="small">{{ $event['text'] }}</div>@endif
                                            <div class="small text-body-secondary">{{ Format::dateTime($event['at']) }}@if ($event['by']) · {{ $event['by'] }}@endif</div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="tab-pane fade" id="tab-sync" role="tabpanel">
                        @if ($syncLogs->isEmpty())
                            <x-empty-state icon="arrow-repeat" :title="__('No router changes yet')" :text="__('Changes are sent to the router when the connection is activated or edited.')" />
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th scope="col">{{ __('Time') }}</th><th scope="col">{{ __('Router') }}</th><th scope="col">{{ __('Action') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
                                    <tbody>
                                        @foreach ($syncLogs as $log)
                                            <tr>
                                                <td class="small">{{ Format::dateTime($log->created_at) }}</td>
                                                <td class="small">{{ $log->router->name ?? '—' }}</td>
                                                <td class="small">{{ __(NetworkSyncLog::ACTIONS[$log->action] ?? $log->action) }}</td>
                                                <td>
                                                    {!! Html::badge(match ($log->status) { 'success' => 'active', 'failed' => 'failed', default => 'pending' }, __(ucfirst($log->status))) !!}
                                                    @if ($log->error)<div class="small text-danger">{{ $log->error }}</div>@endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </x-card>
        </div>
    </div>
@endsection
