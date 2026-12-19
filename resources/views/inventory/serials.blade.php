@extends('layouts.app')
@section('title', __('Serial numbers'))

@section('content')
    <x-page-header :title="bi('Serial numbers')" :description="__('Find any ONU or router by serial or MAC and see where it is now.')"
        :breadcrumbs="[__('Inventory') => route('inventory.items.index'), __('Serial numbers') => null]" />

    <x-data-table :table="$table" :url="route('inventory.serials.index')" />
@endsection
