@extends('layouts.app')
@section('title', __('Routers'))

@section('content')
    <x-page-header :title="bi('Routers')" :description="__('MikroTik routers and RADIUS servers that control subscriber internet access.')" :breadcrumbs="[__('Network') => null, __('Routers') => null]">
        <x-slot:actions>
            @can('routers.manage')
                <a href="{{ route('routers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add router') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($demoMode)
        <div class="alert alert-warning d-flex gap-2" role="status">
            <i class="bi bi-cone-striped"></i>
            <div>{{ __('Demo mode is on: routers are simulated and no real equipment is touched.') }}
                @can('settings.view') <a href="{{ route('settings.edit', 'network') }}" class="alert-link">{{ __('Change') }}</a> @endcan
            </div>
        </div>
    @endif

    <x-data-table :table="$table" :url="route('routers.index')" />
@endsection
