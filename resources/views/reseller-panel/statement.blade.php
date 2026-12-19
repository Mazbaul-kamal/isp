@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Statement'))

@section('content')
    <x-page-header :title="bi('Statement')" :description="__('Every change to your balance: recharges, renewals, commission and refunds.')"
        :breadcrumbs="[__('Reseller Panel') => route('reseller.home'), __('Statement') => null]">
        <x-slot:actions>
            <a href="{{ route('reseller.statement.pdf') }}" target="_blank" rel="noopener" class="btn btn-white"><i class="bi bi-file-earmark-pdf"></i> {{ __('This month (PDF)') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Balance')" :value="Format::money($reseller->balance)" icon="wallet2" :tone="(float) $reseller->balance < 0 ? 'danger' : 'success'" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Recharged this month')" :value="Format::money($month['recharge'])" icon="arrow-down-circle" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Renewals this month')" :value="Format::money(abs($month['renewal']))" icon="arrow-repeat" tone="info" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Commission this month')" :value="Format::money($month['earned'])" icon="percent" tone="warning" />
        </div>
    </div>

    <x-data-table :table="$table" :url="route('reseller.statement')" />
@endsection
