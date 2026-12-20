@extends('layouts.app')
@section('title', __('Transactions'))

@section('content')
    <x-page-header :title="bi('Transactions')" :description="__('Collections, expenses and transfers posted to each book.')" :breadcrumbs="[__('Transactions') => null]">
        <x-slot:actions>
            @can('accounts.manage')
                <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('accounts.ledger.create') }}"><i class="bi bi-plus-lg"></i> {{ __('Record transaction') }}</button>
            @endcan
        </x-slot:actions>
    </x-page-header>
    <x-data-table :table="$table" :url="route('accounts.ledger')" />
@endsection
