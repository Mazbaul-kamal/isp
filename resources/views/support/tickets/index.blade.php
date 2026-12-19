@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Tickets'))

@section('content')
    <x-page-header :title="bi('Tickets')" :description="__('Complaints and service requests from phone, office visits, SMS and the portal, with SLA timers.')"
        :breadcrumbs="[__('Support') => null, __('Tickets') => null]">
        <x-slot:actions>
            @can('tickets.create')
                <a href="{{ route('tickets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('New ticket') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Unresolved')" :value="Format::number($stats['open'])" icon="headset" :href="route('tickets.index', ['filters' => ['status' => 'active']])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Unassigned')" :value="Format::number($stats['unassigned'])" icon="person-dash" tone="warning" :href="route('tickets.index', ['filters' => ['status' => 'active', 'assigned_to' => 'none']])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Past SLA')" :value="Format::number($stats['overdue'])" icon="alarm" tone="danger" :href="route('tickets.index', ['filters' => ['sla' => 'overdue']])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Resolved today')" :value="Format::number($stats['resolved_today'])" icon="check2-circle" tone="success" />
        </div>
    </div>

    <x-data-table :table="$table" :url="route('tickets.index')" />
@endsection
