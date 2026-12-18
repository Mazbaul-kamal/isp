@extends('layouts.app')
@section('title', __('IP Pools'))

@section('content')
    <x-page-header :title="bi('IP Pools')" :description="__('Address ranges handed out by your routers, and public IPs you rent to subscribers.')" :breadcrumbs="[__('Network') => null, __('IP Pools') => null]">
        <x-slot:actions>
            @can('routers.manage')
                @if ($routers->isNotEmpty())
                    <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('pools.create') }}"><i class="bi bi-plus-lg"></i> {{ __('Add IP pool') }}</button>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($routers->isEmpty())
        <x-card>
            <x-empty-state icon="router" :title="__('Add a router first')" :text="__('IP pools belong to a router.')">
                @can('routers.manage')
                    <a href="{{ route('routers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add router') }}</a>
                @endcan
            </x-empty-state>
        </x-card>
    @else
        <x-data-table :table="$table" :url="route('pools.index')" />
    @endif
@endsection
