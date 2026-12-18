@extends('layouts.app')
@php
    $editing = $router->exists;
    $drivers = collect(App\Modules\Network\Models\Router::DRIVERS)->map(fn ($label) => __($label))->all();
@endphp
@section('title', $editing ? __('Edit router') : __('Add router'))

@section('content')
    <x-page-header :title="$editing ? $router->name : bi('Add router')"
        :breadcrumbs="[__('Routers') => route('routers.index'), ($editing ? __('Edit') : __('Add')) => null]" />

    <form method="POST" action="{{ $editing ? route('routers.update', $router) : route('routers.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <x-card>
                    <div class="form-section">
                        <div class="form-section-title">{{ __('Router') }}</div>
                        <div class="form-section-description">{{ __('Give it a name your team recognises, e.g. the POP where it sits.') }}</div>
                        <div class="row">
                            <x-form.input name="name" :label="__('Router name')" :value="$router->name" placeholder="Sherpur POP CCR" required class="col-md-6 mb-3" />
                            <x-form.select name="driver" :label="__('Connection type')" :options="$drivers" :value="$router->driver" :tom="false" required class="col-md-6 mb-3" />
                            <x-form.select name="zone_id" :label="__('Zone')" :options="$zones" :value="$router->zone_id" :placeholder="__('Select zone')" class="col-md-6 mb-3" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('API access') }}</div>
                        <div class="form-section-description">{{ __('On the MikroTik, enable IP → Services → api (8728) or api-ssl (8729) and create a user with full API rights.') }}</div>
                        <div class="row">
                            <x-form.input name="host" :label="__('IP address / host')" :value="$router->host" placeholder="103.120.10.1" required class="col-md-8 mb-3" />
                            <x-form.input name="api_port" type="number" min="1" max="65535" :label="__('API port')" :value="$router->api_port" required class="col-md-4 mb-3" />
                            <x-form.input name="username" :label="__('API username')" :value="$router->username" autocomplete="off" class="col-md-6 mb-3" />
                            <x-form.input name="password" type="password" :label="__('API password')" autocomplete="new-password" :help="$editing ? __('Leave blank to keep the current password.') : null" class="col-md-6 mb-3" />
                            <x-form.switch name="api_ssl" :label="__('Use API-SSL')" :checked="(bool) old('api_ssl', $router->api_ssl)" class="col-12" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Expired subscribers') }}</div>
                        <div class="form-section-description">{{ __('When a bill is overdue the subscriber is disabled. If you set a profile here they are moved to it instead, e.g. one that shows a payment-reminder page.') }}</div>
                        <div class="row">
                            <x-form.input name="expired_profile" :label="__('Expired profile')" :value="$router->expired_profile" placeholder="expired" class="col-md-6 mb-3" />
                            <x-form.input name="radius_secret" type="password" :label="__('RADIUS secret')" autocomplete="new-password" :help="__('Only for FreeRADIUS.')" class="col-md-6 mb-3" />
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="col-lg-4">
                <x-card :title="__('Status')">
                    <x-form.switch name="is_active" :label="__('Active')" :checked="(bool) old('is_active', $router->is_active)" :help="__('Inactive routers are skipped by the health check and sync.')" />
                    <x-form.textarea name="notes" :label="__('Notes')" :value="$router->notes" rows="4" class="mb-0" />
                </x-card>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ $editing ? route('routers.show', $router) : route('routers.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? __('Save changes') : __('Add router') }}</button>
        </div>
    </form>
@endsection
