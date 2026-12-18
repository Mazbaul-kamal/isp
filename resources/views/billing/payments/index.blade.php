@extends('layouts.app')
@php use App\Support\Format; use App\Modules\Billing\Models\Payment; @endphp
@section('title', __('Payments'))

@section('content')
    <x-page-header :title="bi('Payments')" :description="__('Every payment received, with receipt number, method and who received it.')" :breadcrumbs="[__('Payments') => null]" />

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Received today')" :value="Format::money($todayTotal)" icon="cash-coin" tone="success"
                :hint="__(':count payments', ['count' => Format::number($todayCount)])" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Received this month')" :value="Format::money($monthTotal)" icon="calendar-month" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Cash this month')" :value="Format::money($byMethod['cash'] ?? 0)" icon="wallet2" tone="warning" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Mobile banking this month')" :value="Format::money(($byMethod['bkash'] ?? 0) + ($byMethod['nagad'] ?? 0) + ($byMethod['rocket'] ?? 0))" icon="phone" tone="info"
                :hint="__('bKash :bkash · Nagad :nagad', ['bkash' => Format::money($byMethod['bkash'] ?? 0), 'nagad' => Format::money($byMethod['nagad'] ?? 0)])" />
        </div>
    </div>

    <x-data-table :table="$table" :url="route('payments.index')" />
@endsection
