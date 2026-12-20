@extends('layouts.app')
@section('title', __('Account books'))

@section('content')
    <x-page-header :title="bi('Account books')" :description="__('Balances include opening balances and all posted movements.')" :breadcrumbs="[__('Account books') => null]">
        <x-slot:actions>
            @can('accounts.manage')
                <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('accounts.books.create') }}"><i class="bi bi-plus-lg"></i> {{ __('Add account book') }}</button>
            @endcan
        </x-slot:actions>
    </x-page-header>
    <x-data-table :table="$table" :url="route('accounts.books')" />
@endsection
