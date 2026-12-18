@extends('layouts.app')
@section('title', __('Staff Users'))

@section('content')
    <x-page-header :title="bi('Staff Users')" :description="__('People who sign in to manage your ISP.')" :breadcrumbs="[__('Staff Users') => null]">
        <x-slot:actions>
            @can('create', App\Models\User::class)
                <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add user') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-data-table :table="$table" :url="route('users.index')" />
@endsection
