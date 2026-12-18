@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Invoices'))

@section('content')
    <x-page-header :title="bi('Invoices')" :description="__('Monthly bills are created automatically every night. Overdue lines are turned off after the grace days.')" :breadcrumbs="[__('Invoices') => null]">
        @can('billing.generate')
            <x-slot:actions>
                <a href="{{ route('billing-runs.index') }}" class="btn btn-white"><i class="bi bi-calendar-check"></i> {{ __('Billing Runs') }}</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Billed this month')" :value="Format::money($stats['billed'])" icon="receipt" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Collected on this month\'s bills')" :value="Format::money($stats['collected'])" icon="cash-coin" tone="success"
                :hint="$stats['billed'] > 0 ? __(':percent% collected', ['percent' => Format::number(round($stats['collected'] / $stats['billed'] * 100))]) : null" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Total due')" :value="Format::money($stats['due'])" icon="hourglass-split" tone="warning"
                :href="route('invoices.index', ['filters' => ['status' => 'open']])" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Subscribers overdue')" :value="Format::number($stats['overdue'])" icon="exclamation-octagon" tone="danger"
                :href="route('invoices.index', ['filters' => ['status' => 'overdue']])" />
        </div>
    </div>

    <x-data-table :table="$table" :url="route('invoices.index')" />
@endsection
