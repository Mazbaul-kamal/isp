@extends('layouts.app')
@section('title', __('Roles & Permissions'))

@section('content')
    <x-page-header :title="bi('Roles & Permissions')" :description="__('Choose exactly what each role can see and do.')" :breadcrumbs="[__('Roles & Permissions') => null]">
        <x-slot:actions>
            @can('roles.manage')
                <a href="{{ route('roles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('New role') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-data-table :table="$table" :url="route('roles.index')" />
@endsection
