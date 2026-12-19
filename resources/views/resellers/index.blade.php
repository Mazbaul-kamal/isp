@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Resellers'))

@section('content')
    <x-page-header :title="bi('Resellers')" :description="__('Sub-ISPs and agents who sell your lines. They keep a prepaid balance and renew their own customers from it.')"
        :breadcrumbs="[__('Customers') => null, __('Resellers') => null]">
        <x-slot:actions>
            @can('resellers.manage')
                <a href="{{ route('resellers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add reseller') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Resellers')" :value="Format::number((int) $stats->total)" icon="shop" :hint="__(':count active', ['count' => Format::number((int) $stats->active)])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Reseller subscribers')" :value="Format::number($subscriberCount)" icon="people-fill" tone="info"
                :href="route('subscribers.index')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Total reseller balance')" :value="Format::money((float) $stats->balance)" icon="wallet2" tone="success"
                :hint="__('Money resellers have paid in and not used yet')" />
        </div>
    </div>

    <x-data-table :table="$table" :url="route('resellers.index')" />
@endsection
