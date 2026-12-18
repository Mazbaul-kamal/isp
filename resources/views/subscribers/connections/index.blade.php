@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('New Connections'))

@section('content')
    <x-page-header :title="bi('New Connections')" :description="__('Requests from survey to installation. Completed requests become subscribers.')" :breadcrumbs="[__('New Connections') => null]">
        <x-slot:actions>
            @can('connections.manage')
                <a href="{{ route('connections.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('New request') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        @foreach ([
            ['request', 'Waiting for survey', 'clipboard', 'info'],
            ['survey', 'Waiting for installation', 'tools', 'primary'],
            ['installation', 'Waiting for charge', 'cash-coin', 'warning'],
            ['charge', 'Ready to activate', 'check2-circle', 'success'],
        ] as [$stage, $label, $icon, $tone])
            <div class="col-6 col-xl-3">
                <x-stat-card :label="__($label)" :value="Format::number($counts[$stage] ?? 0)" :icon="$icon" :tone="$tone" :href="route('connections.index', ['filters' => ['stage' => $stage]])" />
            </div>
        @endforeach
    </div>

    <x-data-table :table="$table" :url="route('connections.index')" />
@endsection
