@extends('layouts.app')
@section('title', __('Profit and loss by zone'))

@section('content')
    <x-page-header :title="bi('Profit and loss by zone')" :description="__('Cash basis. Opening balances and transfers are excluded. Shared income and expenses appear under Unassigned.')" :breadcrumbs="[__('Profit and loss by zone') => null]">
    </x-page-header>
    <x-data-table :table="$table" :url="route('accounts.profit')" />
@endsection
