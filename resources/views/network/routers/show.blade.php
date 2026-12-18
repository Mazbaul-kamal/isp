@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', $router->name)

@section('content')
    <x-page-header :title="$router->name" :description="$router->host.':'.$router->api_port.' · '.__(App\Modules\Network\Models\Router::DRIVERS[$router->driver] ?? $router->driver)"
        :breadcrumbs="[__('Routers') => route('routers.index'), $router->name => null]">
        <x-slot:actions>
            @can('routers.manage')
                <form method="POST" action="{{ route('routers.test', $router) }}">
                    @csrf
                    <button type="submit" class="btn btn-white"><i class="bi bi-plug"></i> {{ __('Test connection') }}</button>
                </form>
                <a href="{{ route('routers.edit', $router) }}" class="btn btn-primary"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($demoMode)
        <div class="alert alert-warning d-flex gap-2" role="status">
            <i class="bi bi-cone-striped"></i>
            <div>{{ __('Demo mode is on: routers are simulated and no real equipment is touched.') }}</div>
        </div>
    @endif

    @if ($error)
        <div class="alert alert-danger d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-octagon"></i>
            <div>
                <div class="fw-medium">{{ __('Could not reach this router.') }}</div>
                <div class="small">{{ $error }}</div>
                <div class="small mt-1">{{ __('Check the IP address, API port, username and password, and that the API service is enabled on the router.') }}</div>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Status')" :value="__(ucfirst($router->status ?? 'unknown'))" icon="activity" :tone="$router->status === 'online' ? 'success' : 'danger'"
                :hint="$router->last_seen_at ? __('Last seen :time', ['time' => Format::ago($router->last_seen_at)]) : __('Never connected')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Online now')" :value="$live ? Format::number(count($live['sessions'])) : '—'" icon="people" tone="primary" :hint="__('Active PPPoE / hotspot sessions')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('CPU load')" :value="$live && $live['info']->cpuLoad !== null ? Format::number($live['info']->cpuLoad).'%' : '—'" icon="cpu" tone="info" :hint="$live && $live['info']->uptime ? __('Uptime :time', ['time' => $live['info']->uptime]) : null" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Memory used')" :value="$live && $live['info']->memoryUsedPercent() !== null ? Format::number($live['info']->memoryUsedPercent()).'%' : '—'" icon="memory" tone="warning"
                :hint="trim(($router->board ?? '').' '.($router->version ? 'RouterOS '.$router->version : ''))" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <x-card :title="__('Active sessions')" :subtitle="__('Who is connected right now.')" flush>
                @if ($live && count($live['sessions']))
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Username') }}</th>
                                    <th scope="col">{{ __('IP address') }}</th>
                                    <th scope="col">{{ __('MAC address') }}</th>
                                    <th scope="col">{{ __('Uptime') }}</th>
                                    <th scope="col">{{ __('Service') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (array_slice($live['sessions'], 0, 100) as $session)
                                    <tr>
                                        <td class="fw-medium">{{ $session->username }}</td>
                                        <td><code>{{ $session->address ?: '—' }}</code></td>
                                        <td class="small">{{ $session->callerId ?: '—' }}</td>
                                        <td class="small">{{ $session->uptime ?: '—' }}</td>
                                        <td><span class="badge text-bg-light">{{ strtoupper($session->service) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (count($live['sessions']) > 100)
                        <div class="card-footer small text-body-secondary">{{ __('Showing first :count sessions.', ['count' => Format::number(100)]) }}</div>
                    @endif
                @else
                    <x-empty-state icon="wifi-off" :title="__('No active sessions')" :text="$live ? __('Nobody is connected to this router right now.') : __('Connect to the router to see live sessions.')" />
                @endif
            </x-card>
        </div>

        <div class="col-xl-4">
            <x-card :title="__('Router details')" class="mb-4">
                <dl class="row small mb-0">
                    <dt class="col-5 text-body-secondary">{{ __('Identity') }}</dt><dd class="col-7">{{ $router->identity ?: '—' }}</dd>
                    <dt class="col-5 text-body-secondary">{{ __('Board') }}</dt><dd class="col-7">{{ $router->board ?: '—' }}</dd>
                    <dt class="col-5 text-body-secondary">{{ __('Version') }}</dt><dd class="col-7">{{ $router->version ?: '—' }}</dd>
                    <dt class="col-5 text-body-secondary">{{ __('Zone') }}</dt><dd class="col-7">{{ $router->zone?->localName() ?? '—' }}</dd>
                    <dt class="col-5 text-body-secondary">{{ __('Expired profile') }}</dt><dd class="col-7">{{ $router->expired_profile ?: __('Disable account') }}</dd>
                    @if ($router->notes)
                        <dt class="col-5 text-body-secondary">{{ __('Notes') }}</dt><dd class="col-7">{{ $router->notes }}</dd>
                    @endif
                </dl>
            </x-card>

            <x-card :title="__('Profiles on router')" class="mb-4">
                @if ($live && count($live['profiles']))
                    <div class="d-flex flex-wrap gap-1">
                        @foreach ($live['profiles'] as $profile)
                            <span class="badge text-bg-light">{{ $profile }}</span>
                        @endforeach
                    </div>
                @else
                    <p class="small text-body-secondary mb-0">{{ __('No profiles found.') }}</p>
                @endif
            </x-card>

            <x-card :title="__('IP Pools')">
                <x-slot:actions>
                    @can('routers.manage')
                        @if ($live)
                            <form method="POST" action="{{ route('routers.import-pools', $router) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-white"><i class="bi bi-cloud-download"></i> {{ __('Import from router') }}</button>
                            </form>
                        @endif
                    @endcan
                </x-slot:actions>
                @forelse ($router->ipPools as $pool)
                    <div class="d-flex justify-content-between small py-1 border-bottom">
                        <span class="fw-medium">{{ $pool->name }}</span>
                        <code>{{ $pool->range_start }} – {{ $pool->range_end }}</code>
                    </div>
                @empty
                    <p class="small text-body-secondary mb-0">{{ __('No IP pools saved yet.') }}</p>
                @endforelse
            </x-card>
        </div>
    </div>
@endsection
