@extends('layouts.app')
@section('title', __('Zones & Areas'))

@section('content')
    <x-page-header :title="bi('Zones & Areas')" :description="__('Areas you serve. Subscribers, routers and collectors are grouped by zone.')" :breadcrumbs="[__('Network') => null, __('Zones & Areas') => null]">
        <x-slot:actions>
            @can('zones.manage')
                <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('zones.create') }}"><i class="bi bi-plus-lg"></i> {{ __('Add zone') }}</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-data-table :table="$table" :url="route('zones.index')" />
@endsection
