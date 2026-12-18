@extends('layouts.app')
@section('title', __('Packages'))

@section('content')
    <x-page-header :title="bi('Packages')" :description="__('Internet plans you sell, with speed, price and the router profile they use.')" :breadcrumbs="[__('Network') => null, __('Packages') => null]">
        <x-slot:actions>
            @can('packages.manage')
                <a href="{{ route('packages.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add package') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-data-table :table="$table" :url="route('packages.index')" />
@endsection
