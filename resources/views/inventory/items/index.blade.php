@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Inventory'))

@section('content')
    <x-page-header :title="bi('Inventory')" :description="__('ONUs, routers, fiber cable, splitters and connectors: what is in the store, with technicians and at customers.')"
        :breadcrumbs="[__('Inventory') => null]">
        <x-slot:actions>
            @can('inventory.manage')
                <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('inventory.items.create') }}"><i class="bi bi-plus-lg"></i> {{ __('Add item') }}</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-stat-card :label="__('Items')" :value="Format::number($stats['items'])" icon="box-seam" /></div>
        <div class="col-6 col-lg-3"><x-stat-card :label="__('Stock value')" :value="Format::money($stats['value'])" icon="cash-stack" tone="success" :hint="__('In the store, at unit cost')" /></div>
        <div class="col-6 col-lg-3"><x-stat-card :label="__('Low stock')" :value="Format::number($stats['low'])" icon="exclamation-triangle" :tone="$stats['low'] > 0 ? 'warning' : 'secondary'" /></div>
        <div class="col-6 col-lg-3"><x-stat-card :label="__('With technicians')" :value="Format::number($stats['technicians'])" icon="person-badge" tone="info" :href="route('inventory.holdings')" /></div>
    </div>

    <x-data-table :table="$table" :url="route('inventory.items.index')" />
@endsection
