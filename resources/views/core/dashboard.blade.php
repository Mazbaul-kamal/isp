@extends('layouts.app')
@section('title', __('Dashboard'))

@section('content')
    <x-page-header :title="bi('Dashboard')" :description="__('Good to see you, :name.', ['name' => auth()->user()->name])">
        <x-slot:actions>
            <span class="btn btn-white pe-none"><i class="bi bi-calendar3"></i> {{ \App\Support\Format::date(now(), 'l, d F Y') }}</span>
        </x-slot:actions>
    </x-page-header>

    <div data-office-dashboard data-url="{{ route('dashboard.metrics') }}"
        @if(config('broadcasting.default') === 'reverb')
            data-key="{{ config('broadcasting.connections.reverb.key') }}" data-host="{{ config('broadcasting.connections.reverb.options.host') }}"
            data-port="{{ config('broadcasting.connections.reverb.options.port') }}" data-scheme="{{ config('broadcasting.connections.reverb.options.scheme') }}"
            data-auth="{{ url('/broadcasting/auth') }}"
        @endif>
        @include('core.dashboard-metrics')
    </div>

    @can('users.view')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Staff users')" :value="num($staff->total)" icon="people" tone="primary" :href="auth()->user()->can('users.view') ? route('users.index') : null" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Active staff')" :value="num($staff->active)" icon="person-check" tone="success" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Signed in today')" :value="num($staff->logged_in_today)" icon="box-arrow-in-right" tone="accent" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Using 2FA')" :value="num($staff->with_2fa)" icon="shield-check" tone="warning"
                :hint="$staff->total ? __(':percent% of staff', ['percent' => num(round($staff->with_2fa / $staff->total * 100))]) : null" />
        </div>
    </div>

    @endcan
    <div class="row g-3">
        <div class="col-lg-7">
            <x-card :title="__('Recent activity')" :subtitle="__('Latest changes across the system')" :flush="true">
                @can('audit.view')
                    <x-slot:actions>
                        <a href="{{ route('audit.index') }}" class="btn btn-sm btn-white">{{ __('View all') }}</a>
                    </x-slot:actions>
                    <ul class="list-group list-group-flush">
                        @forelse ($recentActivity as $activity)
                            <li class="list-group-item d-flex gap-3 align-items-start py-3">
                                <span class="avatar avatar-sm avatar-initials"><i class="bi bi-clock-history"></i></span>
                                <div class="min-w-0">
                                    <div class="fw-medium">{{ __($activity->description) }}</div>
                                    <div class="small text-body-secondary">{{ $activity->causer?->name ?? __('System') }} · {{ \App\Support\Format::ago($activity->created_at) }}</div>
                                </div>
                            </li>
                        @empty
                            <li class="list-group-item"><x-empty-state icon="clock-history" :title="__('No activity yet')" /></li>
                        @endforelse
                    </ul>
                @else
                    <x-empty-state icon="lock" :title="__('Activity is visible to administrators')" />
                @endcan
            </x-card>
        </div>
        <div class="col-lg-5">
            <x-card :title="__('Getting started')" :subtitle="__('Set up your ISP in a few steps')">
                @php
                    $steps = [
                        ['done' => (bool) setting('general.logo_light') || setting('general.company_name') !== config('app.name'), 'label' => __('Add your company name and logo'), 'route' => 'settings.edit', 'param' => 'general', 'can' => 'settings.update'],
                        ['done' => setting('sms.driver') !== 'log', 'label' => __('Connect an SMS gateway'), 'route' => 'settings.edit', 'param' => 'sms', 'can' => 'settings.update'],
                        ['done' => $staff->total > 1, 'label' => __('Add your staff and assign roles'), 'route' => 'users.create', 'param' => null, 'can' => 'users.create'],
                        ['done' => auth()->user()->hasTwoFactorEnabled(), 'label' => __('Turn on two-factor authentication'), 'route' => 'profile.security', 'param' => null, 'can' => null],
                    ];
                @endphp
                <ul class="list-unstyled mb-0">
                    @foreach ($steps as $step)
                        @if (! $step['can'] || auth()->user()->can($step['can']))
                            <li class="d-flex align-items-center gap-3 py-2">
                                <i class="bi {{ $step['done'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-body-tertiary' }} fs-5"></i>
                                <a href="{{ $step['param'] ? route($step['route'], $step['param']) : route($step['route']) }}" class="{{ $step['done'] ? 'text-body-secondary text-decoration-line-through' : 'text-reset fw-medium' }}">{{ $step['label'] }}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </x-card>
        </div>
    </div>
@endsection
