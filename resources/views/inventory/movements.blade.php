@extends('layouts.app')
@section('title', __('Stock ledger'))

@section('content')
    <x-page-header :title="bi('Stock ledger')" :description="__('Every stock in, stock out, issue, installation and return. Search by serial, MAC, reference or note.')"
        :breadcrumbs="[__('Inventory') => route('inventory.items.index'), __('Stock ledger') => null]" />

    <x-data-table :table="$table" :url="route('inventory.movements.index')" />
@endsection
